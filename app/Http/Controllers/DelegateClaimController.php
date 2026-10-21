<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Data\ClaimChallenge;
use App\Data\SignedMessage;
use App\Http\Requests\VerifyDelegateClaimRequest;
use App\Models\Delegate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
            'delegate' => [
                'username' => $delegate->username,
                'address' => $delegate->address,
                'rank' => $delegate->rank,
                'status' => $delegate->status(),
                'explorerUrl' => $delegate->explorerUrl(),
            ],
            'challenge' => [
                'message' => $challenge->message,
                'expiresAt' => $challenge->expiresAt->toIso8601String(),
                'isVerified' => $challenge->isVerified(),
            ],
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
                    'address' => $delegate->address,
                ]),
            ]);
        }

        $challenge->markAsVerified($request->session(), $delegate, $signedMessage->signature);

        return to_route('delegates.claim.show', $delegate);
    }
}
