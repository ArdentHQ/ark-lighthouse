<?php

declare(strict_types=1);

use App\Models\Delegate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

function claimableDelegate(): Delegate
{
    return Delegate::factory()->create([
        'username' => 'boldninja',
        'address' => 'ARMy9u1XvrZ124JzQq3oeJpjmBEnYkyU7D',
        'public_key' => signArkMessage('')['publicKey'],
        'rank' => 4,
    ]);
}

function pendingClaimMessage(Delegate $delegate): string
{
    return session('claim.challenges.'.$delegate->id.'.message');
}

describe('show', function () {
    it('renders the delegate with a message that expires in 30 minutes', function () {
        $this->freezeTime();
        Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 51);
        $delegate = claimableDelegate();

        $this->get(route('delegates.claim.show', $delegate))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('delegates/claim')
                ->where('delegate', [
                    'username' => 'boldninja',
                    'address' => 'ARMy9u1XvrZ124JzQq3oeJpjmBEnYkyU7D',
                    'rank' => 4,
                    'status' => 'active',
                    'explorer_url' => 'https://live.arkscan.io/addresses/ARMy9u1XvrZ124JzQq3oeJpjmBEnYkyU7D',
                    'is_claimed' => false,
                ])
                ->where('challenge', [
                    'message' => 'ark-claim:boldninja:ARMy9u1XvrZ124JzQq3oeJpjmBEnYkyU7D:'.now()->getTimestamp(),
                    'expiresAt' => now()->addMinutes(30)->toIso8601String(),
                    'isVerified' => false,
                ]),
            );
    });

    it('returns 404 for an unknown delegate', function () {
        $this->get('/delegates/unknown/claim')->assertNotFound();
    });

    it('keeps the same message while it has not expired', function () {
        $delegate = claimableDelegate();
        $this->get(route('delegates.claim.show', $delegate));
        $message = pendingClaimMessage($delegate);

        $this->travel(29)->minutes();

        $this->get(route('delegates.claim.show', $delegate))
            ->assertInertia(fn (Assert $page) => $page->where('challenge.message', $message));
    });

    it('issues a new message once the previous one expired', function () {
        $delegate = claimableDelegate();
        $this->get(route('delegates.claim.show', $delegate));
        $message = pendingClaimMessage($delegate);

        $this->travel(31)->minutes();

        $this->get(route('delegates.claim.show', $delegate))
            ->assertInertia(fn (Assert $page) => $page->whereNot('challenge.message', $message));
    });
});

describe('regenerate', function () {
    it('replaces the pending message and resets a previous verification', function () {
        $delegate = claimableDelegate();
        $this->get(route('delegates.claim.show', $delegate));
        $this->post(route('delegates.claim.verify', $delegate), [
            'signature' => signArkMessage(pendingClaimMessage($delegate))['signature'],
        ]);
        $previousMessage = pendingClaimMessage($delegate);

        $this->travel(1)->minute();

        $this->post(route('delegates.claim.challenge', $delegate))
            ->assertRedirect(route('delegates.claim.show', $delegate));

        expect(pendingClaimMessage($delegate))->not->toBe($previousMessage);
        $this->get(route('delegates.claim.show', $delegate))
            ->assertInertia(fn (Assert $page) => $page->where('challenge.isVerified', false));
    });
});

describe('verify', function () {
    it('marks the claim as verified when the delegate signed the message', function () {
        $delegate = claimableDelegate();
        $this->get(route('delegates.claim.show', $delegate));
        $signature = signArkMessage(pendingClaimMessage($delegate))['signature'];

        $this->post(route('delegates.claim.verify', $delegate), ['signature' => $signature])
            ->assertRedirect(route('delegates.claim.show', $delegate))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('claim.challenges.'.$delegate->id.'.signature', $signature);

        $this->get(route('delegates.claim.show', $delegate))
            ->assertInertia(fn (Assert $page) => $page->where('challenge.isVerified', true));
    });

    it('accepts a schnorr signature as produced by ARK Vault', function () {
        $this->travelTo(CarbonImmutable::createFromTimestamp(1798761600));
        $delegate = claimableDelegate();
        $this->get(route('delegates.claim.show', $delegate));
        $signature = 'd8bfadc5f4bf50e7eb34b4d5ae20d44c173d5e65965b6a1da15c2405a8da5724fe6ab049372c5d4c6c35404464dc7dc007f2337415f966e2da661a70d5b6d46d';

        $this->post(route('delegates.claim.verify', $delegate), [
            'signature' => json_encode([
                'message' => pendingClaimMessage($delegate),
                'signatory' => $delegate->public_key,
                'signature' => $signature,
            ]),
        ])->assertSessionHasNoErrors();

        $this->assertSame($signature, session('claim.challenges.'.$delegate->id.'.signature'));
    });

    it('accepts the full JSON response from ARK Vault', function () {
        $delegate = claimableDelegate();
        $this->get(route('delegates.claim.show', $delegate));
        $message = pendingClaimMessage($delegate);
        ['publicKey' => $publicKey, 'signature' => $signature] = signArkMessage($message);

        $this->post(route('delegates.claim.verify', $delegate), [
            'signature' => json_encode(['message' => $message, 'signatory' => $publicKey, 'signature' => $signature]),
        ])->assertSessionHasNoErrors();

        $this->assertSame($signature, session('claim.challenges.'.$delegate->id.'.signature'));
    });

    it('requires a signature', function () {
        $delegate = claimableDelegate();
        $this->get(route('delegates.claim.show', $delegate));

        $this->post(route('delegates.claim.verify', $delegate), ['signature' => ''])
            ->assertSessionHasErrors(['signature' => 'Signature is required']);
    });

    it('rejects a signature that was not made by the delegate', function () {
        $delegate = claimableDelegate();
        $this->get(route('delegates.claim.show', $delegate));
        $signature = signArkMessage(
            pendingClaimMessage($delegate),
            privateKey: 'a1b2c3d4e5f6a7b8c9d0e1f2a3b4c5d6e7f8a9b0c1d2e3f4a5b6c7d8e9f0a1b2',
        )['signature'];

        $this->post(route('delegates.claim.verify', $delegate), ['signature' => $signature])
            ->assertSessionHasErrors([
                'signature' => "Signature didn't match. Sign the message above with the wallet that registered ARMy9...kyU7D, then paste the signature again.",
            ]);

        $this->assertNull(session('claim.challenges.'.$delegate->id.'.signature'));
    });

    it('rejects a signature once the message expired', function () {
        $delegate = claimableDelegate();
        $this->get(route('delegates.claim.show', $delegate));
        $signature = signArkMessage(pendingClaimMessage($delegate))['signature'];

        $this->travel(31)->minutes();

        $this->post(route('delegates.claim.verify', $delegate), ['signature' => $signature])
            ->assertSessionHasErrors([
                'signature' => 'This message has expired. Generate a new message and sign it again.',
            ]);
    });

    it('rejects a signature when no message was requested in this session', function () {
        $delegate = claimableDelegate();
        $message = 'ark-claim:boldninja:ARMy9u1XvrZ124JzQq3oeJpjmBEnYkyU7D:'.now()->getTimestamp();

        $this->post(route('delegates.claim.verify', $delegate), [
            'signature' => signArkMessage($message)['signature'],
        ])->assertSessionHasErrors([
            'signature' => 'This message has expired. Generate a new message and sign it again.',
        ]);
    });
});
