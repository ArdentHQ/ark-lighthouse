<?php

declare(strict_types=1);

use App\Models\Delegate;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->user = User::factory()->create();
});

/**
 * Seed one delegate per status and claim combination, with an active set of two.
 */
function seedUserDelegates(User $user): void
{
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 2);

    Delegate::factory()->claimed($user)->create(['username' => 'active_mine', 'rank' => 1]);
    Delegate::factory()->create(['username' => 'active_unclaimed', 'rank' => 2]);
    Delegate::factory()->claimed()->create(['username' => 'standby_claimed', 'rank' => 3]);
    Delegate::factory()->create(['username' => 'standby_unranked', 'rank' => null]);
    Delegate::factory()->resigned()->create(['username' => 'resigned']);
}

it('should redirect guests to the login page', function () {
    $this->get(route('delegates.index'))
        ->assertRedirect(route('login'));
});

it('should redirect unverified users to the email verification notice', function () {
    $this->actingAs(User::factory()->unverified()->create())
        ->get(route('delegates.index'))
        ->assertRedirect(route('verification.notice'));
});

it('should list every delegate ranked with unranked delegates last by default', function () {
    seedUserDelegates($this->user);

    $this->actingAs($this->user)
        ->get(route('delegates.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('delegates/index')
            ->where('delegates.data.0.username', 'active_mine')
            ->where('delegates.data.3.username', 'resigned')
            ->where('delegates.data.4.username', 'standby_unranked')
            ->where('delegates.meta.total', 5)
            ->where('perPageOptions', [10, 25, 50])
            ->where('direction', 'asc')
            ->where('search', '')
            ->where('status', null)
            ->missing('filters'),
        );
});

it('should count the delegates in each status', function () {
    seedUserDelegates($this->user);

    $this->actingAs($this->user)
        ->get(route('delegates.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('statusCounts', [
                'all' => 5,
                'active' => 2,
                'standby' => 2,
                'resigned' => 1,
            ]),
        );
});

it('should flag the delegates claimed by the user apart from those claimed by others', function () {
    seedUserDelegates($this->user);

    $this->actingAs($this->user)
        ->get(route('delegates.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('delegates.data.0.username', 'active_mine')
            ->where('delegates.data.0.is_claimed', true)
            ->where('delegates.data.0.is_claimed_by_user', true)
            ->where('delegates.data.1.username', 'active_unclaimed')
            ->where('delegates.data.1.is_claimed', false)
            ->where('delegates.data.1.is_claimed_by_user', false)
            ->where('delegates.data.2.username', 'standby_claimed')
            ->where('delegates.data.2.is_claimed', true)
            ->where('delegates.data.2.is_claimed_by_user', false),
        );
});

it('should only list the delegates in the requested status', function (string $status, array $usernames) {
    seedUserDelegates($this->user);

    $this->actingAs($this->user)
        ->get(route('delegates.index', ['status' => $status]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('status', $status)
            ->where('delegates.data', fn ($delegates) => collect($delegates)->pluck('username')->all() === $usernames),
        );
})->with([
    'active' => ['active', ['active_mine', 'active_unclaimed']],
    'standby' => ['standby', ['standby_claimed', 'standby_unranked']],
    'resigned' => ['resigned', ['resigned']],
]);

it('should ignore any requested quick filters', function () {
    seedUserDelegates($this->user);

    $this->actingAs($this->user)
        ->get(route('delegates.index', ['filters' => ['standby', 'not_confirmed', 'unclaimed']]))
        ->assertInertia(fn (Assert $page) => $page
            ->missing('filters')
            ->where('delegates.meta.total', 5),
        );
});

it('should ignore unknown statuses', function () {
    seedUserDelegates($this->user);

    $this->actingAs($this->user)
        ->get(route('delegates.index', ['status' => 'unknown']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('status', null)
            ->where('delegates.meta.total', 5),
        );
});

it('should narrow the delegates down by the search term', function () {
    seedUserDelegates($this->user);

    $this->actingAs($this->user)
        ->get(route('delegates.index', ['search' => 'standby']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('search', 'standby')
            ->where('delegates.meta.total', 2),
        );
});

it('should not open the claim panel when no delegate was asked for', function () {
    seedUserDelegates($this->user);

    $this->actingAs($this->user)
        ->get(route('delegates.index'))
        ->assertInertia(fn (Assert $page) => $page->where('claim', null));
});

it('should open the claim panel with a message to sign for the requested delegate', function (string $username, bool $isClaimed) {
    $this->freezeTime();
    seedUserDelegates($this->user);
    $delegate = Delegate::query()->where('username', $username)->sole();

    $this->actingAs($this->user)
        ->get(route('delegates.index', ['claim' => $username]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('claim.delegate.username', $username)
            ->where('claim.delegate.is_claimed', $isClaimed)
            ->where('claim.challenge', [
                'message' => sprintf('ark-claim:%s:%s:%d', $username, $delegate->address, now()->getTimestamp()),
                'expiresAt' => now()->addMinutes(30)->toIso8601String(),
                'isVerified' => false,
            ]),
        );

    expect(session('claim.challenges.'.$delegate->id.'.message'))
        ->toBe(sprintf('ark-claim:%s:%s:%d', $username, $delegate->address, now()->getTimestamp()));
})->with([
    'unclaimed' => ['active_unclaimed', false],
    'claimed by another user' => ['standby_claimed', true],
]);

it('should name the message to sign with the prefix the deployment configures', function () {
    config()->set('services.ark.claim_message_prefix', 'mainsail-claim');
    $this->freezeTime();
    seedUserDelegates($this->user);
    $delegate = Delegate::query()->where('username', 'active_unclaimed')->sole();

    $this->actingAs($this->user)
        ->get(route('delegates.index', ['claim' => 'active_unclaimed']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('claim.challenge.message', sprintf('mainsail-claim:%s:%s:%d', 'active_unclaimed', $delegate->address, now()->getTimestamp())),
        );
});

it('should drop a claim that can no longer be made while keeping the rest of the query', function (string $username) {
    seedUserDelegates($this->user);

    $this->actingAs($this->user)
        ->get(route('delegates.index', ['search' => 'a', 'page' => 2, 'claim' => $username]))
        ->assertRedirect(route('delegates.index', ['search' => 'a', 'page' => 2]));
})->with([
    'already claimed by the user' => ['active_mine'],
    'resigned' => ['resigned'],
    'unknown' => ['unknown'],
]);
