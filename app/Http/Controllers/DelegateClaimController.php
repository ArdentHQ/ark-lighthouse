<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Data\ClaimChallenge;
use App\Data\SignedMessage;
use App\Http\Requests\StoreDelegateClaimAccountRequest;
use App\Http\Requests\UpdateDelegateClaimEmailRequest;
use App\Http\Requests\VerifyDelegateClaimRequest;
use App\Http\Resources\DelegateResource;
use App\Models\Delegate;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class DelegateClaimController extends Controller
{
    /**
     * Show the claim flow for the delegate with its pending challenge.
     */
    public function show(Request $request, Delegate $delegate): Response
    {
        $challenge = ClaimChallenge::current($request->session(), $delegate);

        return Inertia::render('delegates/claim', [
            'delegate' => DelegateResource::make($delegate)->resolve($request),
            'challenge' => [
                'message' => $challenge->message,
                'expiresAt' => $challenge->expiresAt->toIso8601String(),
                'isVerified' => $challenge->isVerified(),
            ],
            'isClaimedByUser' => $request->user()?->delegates()->whereKey($delegate)->exists() ?? false,
        ]);
    }

    /**
     * Replace the delegate's challenge with a new message to sign.
     */
    public function regenerate(Request $request, Delegate $delegate): RedirectResponse
    {
        ClaimChallenge::issue($request->session(), $delegate);

        return to_route('delegates.claim.show', $delegate);
    }

    /**
     * Verify the signature against the delegate's public key and pending challenge.
     */
    public function verify(VerifyDelegateClaimRequest $request, Delegate $delegate): RedirectResponse
    {
        $challenge = ClaimChallenge::find($request->session(), $delegate);

        if ($challenge === null || $challenge->isExpired()) {
            throw ValidationException::withMessages([
                'signature' => __('This message has expired. Generate a new message and sign it again.'),
            ]);
        }

        $signedMessage = SignedMessage::fromInput($request->string('signature')->toString());

        if (! $signedMessage->verify($challenge->message, $delegate->public_key)) {
            throw ValidationException::withMessages([
                'signature' => __("Signature didn't match. Sign the message above with the wallet that registered :address, then paste the signature again.", [
                    'address' => Str::substr($delegate->address, 0, 5).'...'.Str::substr($delegate->address, -5),
                ]),
            ]);
        }

        $challenge->markAsVerified($request->session(), $delegate, $signedMessage->signature);

        return to_route('delegates.claim.show', $delegate);
    }

    /**
     * Create the account that claims the delegate, verifying the signature from the previous step again.
     */
    public function storeAccount(StoreDelegateClaimAccountRequest $request, Delegate $delegate): RedirectResponse
    {
        $challenge = ClaimChallenge::find($request->session(), $delegate);

        if (
            $challenge === null
            || $challenge->signature === null
            || $challenge->isExpired()
            || ! SignedMessage::fromInput($challenge->signature)->verify($challenge->message, $delegate->public_key)
        ) {
            throw ValidationException::withMessages([
                'challenge' => __('Your ownership verification expired. Sign a new message to continue.'),
            ]);
        }

        $user = DB::transaction(function () use ($request, $delegate): User {
            $user = User::create([
                'name' => $delegate->username,
                'email' => $request->string('email')->toString(),
                'password' => $request->string('password')->toString(),
            ]);

            $user->delegates()->attach($delegate);

            return $user;
        });

        event(new Registered($user));

        ClaimChallenge::forget($request->session(), $delegate);
        Auth::login($user);
        $request->session()->regenerate();

        return to_route('delegates.claim.show', $delegate);
    }

    /**
     * Move the claiming account to a new email address and send the verification link there.
     * The link already sent stops working because it is signed for the previous address.
     */
    public function updateEmail(UpdateDelegateClaimEmailRequest $request, Delegate $delegate): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($user->delegates()->whereKey($delegate)->exists(), 403);

        $user->forceFill([
            'email' => $request->string('email')->toString(),
            'email_verified_at' => null,
        ])->save();

        $user->sendEmailVerificationNotification();

        return to_route('delegates.claim.show', $delegate);
    }
}
