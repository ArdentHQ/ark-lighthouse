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
use App\Networks\Network;
use Carbon\CarbonImmutable;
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
    public function __construct(private readonly Network $network) {}

    /**
     * Seconds the user waits before another verification email can be sent.
     */
    private const int RESEND_COOLDOWN_SECONDS = 60;

    private const string VERIFICATION_SENT_AT_KEY = 'claim.verification_sent_at';

    /**
     * Show the claim flow for the delegate with its pending challenge.
     */
    public function show(Request $request, Delegate $delegate): Response
    {
        $challenge = ClaimChallenge::current($request->session(), $delegate);

        return Inertia::render('delegates/claim', [
            'delegate' => DelegateResource::make($delegate)->resolve($request),
            'challenge' => $challenge->toArray(),
            'isClaimedByUser' => $request->user()?->delegates()->whereKey($delegate)->exists() ?? false,
            'resendAvailableAt' => $this->resendAvailableAt($request)?->toIso8601String(),
        ]);
    }

    /**
     * Replace the delegate's challenge with a new message to sign, keeping the
     * user on the page the claim was shown on.
     */
    public function regenerate(Request $request, Delegate $delegate): RedirectResponse
    {
        ClaimChallenge::issue($request->session(), $delegate);

        return back(fallback: route('delegates.claim.show', $delegate));
    }

    /**
     * Verify the signature against the delegate's public key and pending challenge.
     * A logged in user already has an account, so the delegate is claimed right away.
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

        $user = $request->user();

        if ($user === null) {
            $challenge->markAsVerified($request->session(), $delegate, $signedMessage->signature);

            return to_route('delegates.claim.show', $delegate);
        }

        $user->delegates()->syncWithoutDetaching([$delegate->getKey()]);
        ClaimChallenge::forget($request->session(), $delegate);

        Inertia::flash('toast', [
            'type' => 'success',
            'title' => __(':delegate linked', ['delegate' => Str::ucfirst($this->network->delegateTermSingular())]),
            'message' => __(":username is now linked to your account. You'll receive updates and alerts for it.", ['username' => $delegate->displayName()]),
        ]);

        return back(fallback: route('delegates.claim.show', $delegate));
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
                'name' => $delegate->displayName(),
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
     * Unclaim the delegate from the user's account. Without a delegate left
     * the dashboard is restricted, so the user is sent to the delegate list
     * to claim another one.
     */
    public function destroy(Request $request, Delegate $delegate): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($user->delegates()->whereKey($delegate)->exists(), 403);

        $user->delegates()->detach($delegate);

        Inertia::flash('toast', [
            'type' => 'success',
            'title' => __(':delegate unclaimed', ['delegate' => Str::ucfirst($this->network->delegateTermSingular())]),
            'message' => __(':username was removed from your account.', ['username' => $delegate->displayName()]),
        ]);

        if ($user->delegates()->doesntExist()) {
            return to_route('delegates.index');
        }

        return back(fallback: route('dashboard'));
    }

    /**
     * Move the claiming account to a new email address and send the verification link there.
     * The link already sent stops working because it is signed for the previous address.
     * A verified account changes its email from settings, which asks for 2FA and notifies the old address.
     */
    public function updateEmail(UpdateDelegateClaimEmailRequest $request, Delegate $delegate): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($user->delegates()->whereKey($delegate)->exists(), 403);
        abort_if($user->hasVerifiedEmail(), 403);

        $user->forceFill([
            'email' => $request->string('email')->toString(),
            'email_verified_at' => null,
        ])->save();

        $this->sendVerificationEmail($request, $user);

        return to_route('delegates.claim.show', $delegate);
    }

    /**
     * Send the claiming account another verification link, at most once per cooldown.
     */
    public function resendVerification(Request $request, Delegate $delegate): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($user->delegates()->whereKey($delegate)->exists(), 403);
        abort_if($this->resendAvailableAt($request) !== null, 429);

        if (! $user->hasVerifiedEmail()) {
            $this->sendVerificationEmail($request, $user);
        }

        return to_route('delegates.claim.show', $delegate);
    }

    /**
     * Send the verification link and start the resend cooldown.
     */
    private function sendVerificationEmail(Request $request, User $user): void
    {
        $user->sendEmailVerificationNotification();

        $request->session()->put(self::VERIFICATION_SENT_AT_KEY, now()->getTimestamp());
    }

    /**
     * When another verification email can be sent, or null when it already can.
     */
    private function resendAvailableAt(Request $request): ?CarbonImmutable
    {
        $sentAt = $request->session()->get(self::VERIFICATION_SENT_AT_KEY);

        if (! is_int($sentAt)) {
            return null;
        }

        $availableAt = CarbonImmutable::createFromTimestamp($sentAt)->addSeconds(self::RESEND_COOLDOWN_SECONDS);

        return $availableAt->isFuture() ? $availableAt : null;
    }
}
