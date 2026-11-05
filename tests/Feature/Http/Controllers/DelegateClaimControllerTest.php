<?php

declare(strict_types=1);

use App\Models\Delegate;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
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

function verifyClaimOwnership(Delegate $delegate): void
{
    test()->get(route('delegates.claim.show', $delegate));
    test()->post(route('delegates.claim.verify', $delegate), [
        'signature' => signArkMessage(pendingClaimMessage($delegate))['signature'],
    ]);
}

/**
 * @return array{email: string, password: string, password_confirmation: string}
 */
function claimAccountInput(array $overrides = []): array
{
    return [
        'email' => 'ops@arkvalidator.io',
        'password' => 'correct-horse-battery-staple',
        'password_confirmation' => 'correct-horse-battery-staple',
        ...$overrides,
    ];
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

    it('should send the user back to the claim panel they asked for a new message from', function () {
        $delegate = claimableDelegate();
        $panelUrl = route('delegates.index', ['claim' => $delegate->address]);
        $this->actingAs(User::factory()->create())->get($panelUrl);
        $previousMessage = pendingClaimMessage($delegate);

        $this->travel(1)->minute();

        $this->from($panelUrl)
            ->post(route('delegates.claim.challenge', $delegate))
            ->assertRedirect($panelUrl);

        expect(pendingClaimMessage($delegate))->not->toBe($previousMessage);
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

    it('should claim the delegate for a logged in user and send them back to where they claimed it', function () {
        $user = User::factory()->create();
        $delegate = claimableDelegate();
        $panelUrl = route('delegates.index', ['search' => 'bold', 'claim' => $delegate->address]);
        $this->actingAs($user)->get($panelUrl);

        $this->from($panelUrl)
            ->post(route('delegates.claim.verify', $delegate), [
                'signature' => signArkMessage(pendingClaimMessage($delegate))['signature'],
            ])
            ->assertRedirect($panelUrl)
            ->assertSessionHasNoErrors()
            ->assertSessionMissing('claim.challenges.'.$delegate->id)
            ->assertInertiaFlash('toast', [
                'type' => 'success',
                'title' => 'Validator linked',
                'message' => "boldninja is now linked to your account. You'll receive updates and alerts for it.",
            ]);

        expect($user->delegates()->pluck('delegates.id')->all())->toBe([$delegate->id]);
    });

    it('should keep the delegates a logged in user already claimed when they claim more one after another', function () {
        $user = User::factory()->create();
        $alreadyClaimed = Delegate::factory()->claimed($user)->create();
        $first = claimableDelegate();
        $secondKey = 'a1b2c3d4e5f6a7b8c9d0e1f2a3b4c5d6e7f8a9b0c1d2e3f4a5b6c7d8e9f0a1b2';
        $second = Delegate::factory()->create(['public_key' => signArkMessage('', $secondKey)['publicKey']]);
        $this->actingAs($user)
            ->get(route('delegates.index', ['claim' => $first->address]))
            ->assertInertia(fn (Assert $page) => $page->where('claim.delegate.username', $first->username));

        verifyClaimOwnership($first);

        $this->get(route('delegates.index', ['claim' => $second->address]))
            ->assertInertia(fn (Assert $page) => $page->where('claim.delegate.username', $second->username));
        $this->post(route('delegates.claim.verify', $second), [
            'signature' => signArkMessage(pendingClaimMessage($second), $secondKey)['signature'],
        ])->assertSessionHasNoErrors();

        expect($user->delegates()->pluck('delegates.id')->sort()->values()->all())
            ->toBe([$alreadyClaimed->id, $first->id, $second->id]);
    });

    it('should not claim the same delegate twice for a logged in user', function () {
        $user = User::factory()->create();
        $delegate = claimableDelegate();
        $user->delegates()->attach($delegate);
        $this->actingAs($user)->get(route('delegates.claim.show', $delegate));

        $this->post(route('delegates.claim.verify', $delegate), [
            'signature' => signArkMessage(pendingClaimMessage($delegate))['signature'],
        ])->assertRedirect(route('delegates.claim.show', $delegate));

        expect($user->delegates()->count())->toBe(1);
    });

    it('should not claim the delegate for a logged in user when the signature does not match', function () {
        $user = User::factory()->create();
        $delegate = claimableDelegate();
        $this->actingAs($user)->get(route('delegates.claim.show', $delegate));

        $this->post(route('delegates.claim.verify', $delegate), [
            'signature' => signArkMessage(
                pendingClaimMessage($delegate),
                privateKey: 'a1b2c3d4e5f6a7b8c9d0e1f2a3b4c5d6e7f8a9b0c1d2e3f4a5b6c7d8e9f0a1b2',
            )['signature'],
        ])->assertSessionHasErrors('signature');

        expect($user->delegates()->exists())->toBeFalse();
    });
});

describe('storeAccount', function () {
    it('creates a logged in account that owns the delegate and sends the verification email', function () {
        Notification::fake();
        $delegate = claimableDelegate();
        verifyClaimOwnership($delegate);

        $this->post(route('delegates.claim.account', $delegate), claimAccountInput())
            ->assertRedirect(route('delegates.claim.show', $delegate))
            ->assertSessionHasNoErrors()
            ->assertSessionMissing('claim.challenges.'.$delegate->id);

        $user = User::query()->sole();
        expect($user->email)->toBe('ops@arkvalidator.io')
            ->and($user->email_verified_at)->toBeNull()
            ->and($user->delegates->modelKeys())->toBe([$delegate->id]);
        $this->assertAuthenticatedAs($user);
        Notification::assertSentTo($user, VerifyEmail::class);

        $this->get(route('delegates.claim.show', $delegate))
            ->assertInertia(fn (Assert $page) => $page
                ->where('isClaimedByUser', true)
                ->where('delegate.is_claimed', true));
    });

    it('names the account after the delegate address when it has no username', function () {
        Notification::fake();
        $delegate = claimableDelegate();
        $delegate->update(['username' => null]);
        verifyClaimOwnership($delegate);

        $this->post(route('delegates.claim.account', $delegate), claimAccountInput())
            ->assertSessionHasNoErrors();

        expect(User::query()->sole()->name)->toBe($delegate->address);
    });

    it('requires the ownership to be verified first', function () {
        $delegate = claimableDelegate();
        $this->get(route('delegates.claim.show', $delegate));

        $this->post(route('delegates.claim.account', $delegate), claimAccountInput())
            ->assertSessionHasErrors([
                'challenge' => 'Your ownership verification expired. Sign a new message to continue.',
            ]);

        $this->assertDatabaseEmpty('users');
        $this->assertGuest();
    });

    it('rejects the account once the signed message expired', function () {
        $delegate = claimableDelegate();
        verifyClaimOwnership($delegate);

        $this->travel(31)->minutes();

        $this->post(route('delegates.claim.account', $delegate), claimAccountInput())
            ->assertSessionHasErrors([
                'challenge' => 'Your ownership verification expired. Sign a new message to continue.',
            ]);

        $this->assertDatabaseEmpty('users');
    });

    it('rejects a verified signature that belongs to another delegate', function () {
        $delegate = claimableDelegate();
        verifyClaimOwnership($delegate);
        $delegate->update(['public_key' => signArkMessage('', privateKey: 'a1b2c3d4e5f6a7b8c9d0e1f2a3b4c5d6e7f8a9b0c1d2e3f4a5b6c7d8e9f0a1b2')['publicKey']]);

        $this->post(route('delegates.claim.account', $delegate), claimAccountInput())
            ->assertSessionHasErrors('challenge');

        $this->assertDatabaseEmpty('users');
    });

    it('rejects an invalid email address', function () {
        $delegate = claimableDelegate();
        verifyClaimOwnership($delegate);

        $this->post(route('delegates.claim.account', $delegate), claimAccountInput(['email' => 'not-an-email']))
            ->assertSessionHasErrors(['email' => 'Enter a valid email address']);
    });

    it('rejects an email that already has an account', function () {
        User::factory()->create(['email' => 'ops@arkvalidator.io']);
        $delegate = claimableDelegate();
        verifyClaimOwnership($delegate);

        $this->post(route('delegates.claim.account', $delegate), claimAccountInput())
            ->assertSessionHasErrors(['email' => 'The email has already been taken.']);
    });

    it('rejects passwords that do not match', function () {
        $delegate = claimableDelegate();
        verifyClaimOwnership($delegate);

        $this->post(route('delegates.claim.account', $delegate), claimAccountInput(['password_confirmation' => 'something-else-entirely']))
            ->assertSessionHasErrors(['password' => 'Passwords do not match.']);
    });

    it('is not available to a logged in user', function () {
        $delegate = claimableDelegate();

        $this->actingAs(User::factory()->create())
            ->post(route('delegates.claim.account', $delegate), claimAccountInput())
            ->assertRedirect();

        expect($delegate->users()->exists())->toBeFalse();
    });
});

describe('resigned delegates', function () {
    it('sends visitors back to the delegate list', function () {
        $delegate = Delegate::factory()->resigned()->create();

        $this->get(route('delegates.claim.show', $delegate))
            ->assertRedirect(route('home'))
            ->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'Resigned validators cannot be claimed.']);

        expect(session()->has('claim.challenges.'.$delegate->id))->toBeFalse();
    });

    it('rejects every step of the claim', function (string $step) {
        $delegate = Delegate::factory()->resigned()->create();

        $this->post(route($step, $delegate), ['signature' => 'irrelevant', ...claimAccountInput()])
            ->assertRedirect(route('home'));

        $this->assertDatabaseEmpty('users');
    })->with(['delegates.claim.challenge', 'delegates.claim.verify', 'delegates.claim.account']);
});

describe('destroy', function () {
    it('should redirect guests to the login page', function () {
        $delegate = Delegate::factory()->claimed()->create();

        $this->delete(route('delegates.claim.destroy', $delegate))
            ->assertRedirect(route('login'));

        expect($delegate->users()->exists())->toBeTrue();
    });

    it('should unclaim the delegate and send the user back while they still have other delegates', function () {
        $user = User::factory()->create();
        $delegate = Delegate::factory()->claimed($user)->create(['username' => 'nova_node']);
        $remaining = Delegate::factory()->claimed($user)->create();

        $this->actingAs($user)
            ->from(route('dashboard'))
            ->delete(route('delegates.claim.destroy', $delegate))
            ->assertRedirect(route('dashboard'))
            ->assertInertiaFlash('toast', [
                'type' => 'success',
                'title' => 'Validator unclaimed',
                'message' => 'nova_node was removed from your account.',
            ]);

        expect($user->delegates()->pluck('delegates.id')->all())->toBe([$remaining->id]);
    });

    it('should name an unclaimed delegate without a username by its address', function () {
        $user = User::factory()->create();
        $delegate = Delegate::factory()->claimed($user)->withoutUsername()->create(['address' => 'AUnnamed']);

        $this->actingAs($user)
            ->delete(route('delegates.claim.destroy', $delegate))
            ->assertInertiaFlash('toast', [
                'type' => 'success',
                'title' => 'Validator unclaimed',
                'message' => 'AUnnamed was removed from your account.',
            ]);
    });

    it('should send the user to the delegate list once their last delegate is unclaimed', function () {
        $user = User::factory()->create();
        $delegate = Delegate::factory()->claimed($user)->create(['username' => 'nova_node']);

        $this->actingAs($user)
            ->from(route('dashboard'))
            ->delete(route('delegates.claim.destroy', $delegate))
            ->assertRedirect(route('delegates.index'))
            ->assertInertiaFlash('toast', [
                'type' => 'success',
                'title' => 'Validator unclaimed',
                'message' => 'nova_node was removed from your account.',
            ]);

        expect($user->delegates()->exists())->toBeFalse();
    });

    it('should keep the delegate claimed by other accounts', function () {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $delegate = Delegate::factory()->claimed($user)->create();
        $otherUser->delegates()->attach($delegate);

        $this->actingAs($user)
            ->delete(route('delegates.claim.destroy', $delegate));

        expect($delegate->users()->pluck('users.id')->all())->toBe([$otherUser->id]);
    });

    it('should forbid unclaiming a delegate the user has not claimed', function () {
        $user = User::factory()->withDelegate()->create();
        $delegate = Delegate::factory()->claimed()->create();

        $this->actingAs($user)
            ->delete(route('delegates.claim.destroy', $delegate))
            ->assertForbidden();

        expect($delegate->users()->exists())->toBeTrue()
            ->and($user->delegates()->count())->toBe(1);
    });
});

describe('updateEmail', function () {
    it('moves the account to the new email and sends a fresh verification link there', function () {
        Notification::fake();
        $delegate = claimableDelegate();
        $user = User::factory()->unverified()->create(['email' => 'ops@arkvalidator.io']);
        $user->delegates()->attach($delegate);

        $this->actingAs($user)
            ->put(route('delegates.claim.email', $delegate), ['email' => 'new@arkvalidator.io'])
            ->assertRedirect(route('delegates.claim.show', $delegate))
            ->assertSessionHasNoErrors();

        expect($user->fresh()->email)->toBe('new@arkvalidator.io');
        Notification::assertSentTo($user, VerifyEmail::class);
    });

    it('waits a minute before the link can be resent', function () {
        Notification::fake();
        $this->freezeTime();
        $delegate = claimableDelegate();
        $user = User::factory()->unverified()->create();
        $user->delegates()->attach($delegate);

        $this->actingAs($user)
            ->put(route('delegates.claim.email', $delegate), ['email' => 'new@arkvalidator.io']);

        $this->get(route('delegates.claim.show', $delegate))
            ->assertInertia(fn (Assert $page) => $page->where('resendAvailableAt', now()->addMinute()->toIso8601String()));
    });

    it('marks the email as unverified again', function () {
        Notification::fake();
        $delegate = claimableDelegate();
        $user = User::factory()->create();
        $user->delegates()->attach($delegate);

        $this->actingAs($user)
            ->put(route('delegates.claim.email', $delegate), ['email' => 'new@arkvalidator.io']);

        expect($user->fresh()->email_verified_at)->toBeNull();
    });

    it('rejects the email the account already uses', function () {
        $delegate = claimableDelegate();
        $user = User::factory()->unverified()->create(['email' => 'ops@arkvalidator.io']);
        $user->delegates()->attach($delegate);

        $this->actingAs($user)
            ->put(route('delegates.claim.email', $delegate), ['email' => 'ops@arkvalidator.io'])
            ->assertSessionHasErrors(['email' => 'Enter a different email address']);
    });

    it('rejects an email that belongs to another account', function () {
        User::factory()->create(['email' => 'taken@arkvalidator.io']);
        $delegate = claimableDelegate();
        $user = User::factory()->unverified()->create();
        $user->delegates()->attach($delegate);

        $this->actingAs($user)
            ->put(route('delegates.claim.email', $delegate), ['email' => 'taken@arkvalidator.io'])
            ->assertSessionHasErrors(['email' => 'The email has already been taken.']);
    });

    it('rejects an invalid email address', function () {
        $delegate = claimableDelegate();
        $user = User::factory()->unverified()->create();
        $user->delegates()->attach($delegate);

        $this->actingAs($user)
            ->put(route('delegates.claim.email', $delegate), ['email' => 'not-an-email'])
            ->assertSessionHasErrors(['email' => 'Enter a valid email address']);
    });

    it('forbids users who did not claim the delegate', function () {
        $delegate = claimableDelegate();
        $user = User::factory()->unverified()->create(['email' => 'ops@arkvalidator.io']);

        $this->actingAs($user)
            ->put(route('delegates.claim.email', $delegate), ['email' => 'new@arkvalidator.io'])
            ->assertForbidden();

        expect($user->fresh()->email)->toBe('ops@arkvalidator.io');
    });

    it('requires a logged in user', function () {
        $delegate = claimableDelegate();

        $this->put(route('delegates.claim.email', $delegate), ['email' => 'new@arkvalidator.io'])
            ->assertRedirect(route('login'));
    });
});

describe('resendVerification', function () {
    it('sends another verification link and waits a minute before the next one', function () {
        Notification::fake();
        $this->freezeTime();
        $delegate = claimableDelegate();
        $user = User::factory()->unverified()->create();
        $user->delegates()->attach($delegate);

        $this->actingAs($user)
            ->get(route('delegates.claim.show', $delegate))
            ->assertInertia(fn (Assert $page) => $page->where('resendAvailableAt', null));

        $this->post(route('delegates.claim.verification', $delegate))
            ->assertRedirect(route('delegates.claim.show', $delegate));

        Notification::assertSentToTimes($user, VerifyEmail::class, 1);
        $this->get(route('delegates.claim.show', $delegate))
            ->assertInertia(fn (Assert $page) => $page->where('resendAvailableAt', now()->addMinute()->toIso8601String()));
    });

    it('refuses to resend before the minute is over', function () {
        Notification::fake();
        $delegate = claimableDelegate();
        $user = User::factory()->unverified()->create();
        $user->delegates()->attach($delegate);

        $this->actingAs($user)->post(route('delegates.claim.verification', $delegate));
        $this->travel(59)->seconds();

        $this->post(route('delegates.claim.verification', $delegate))->assertTooManyRequests();

        $this->travel(2)->seconds();

        $this->post(route('delegates.claim.verification', $delegate))->assertRedirect();
        Notification::assertSentToTimes($user, VerifyEmail::class, 2);
    });

    it('does not send a link to an already verified email', function () {
        Notification::fake();
        $delegate = claimableDelegate();
        $user = User::factory()->create();
        $user->delegates()->attach($delegate);

        $this->actingAs($user)
            ->post(route('delegates.claim.verification', $delegate))
            ->assertRedirect(route('delegates.claim.show', $delegate));

        Notification::assertNothingSent();
    });

    it('forbids users who did not claim the delegate', function () {
        $delegate = claimableDelegate();

        $this->actingAs(User::factory()->unverified()->create())
            ->post(route('delegates.claim.verification', $delegate))
            ->assertForbidden();
    });
});
