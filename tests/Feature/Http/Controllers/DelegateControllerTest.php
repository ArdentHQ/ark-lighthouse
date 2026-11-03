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
            ->where('filters', []),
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

it('should only list the delegates matching the requested quick filters', function (array $filters, array $usernames) {
    seedUserDelegates($this->user);

    $this->actingAs($this->user)
        ->get(route('delegates.index', ['filters' => $filters]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters', $filters)
            ->where('delegates.data', fn ($delegates) => collect($delegates)->pluck('username')->all() === $usernames),
        );
})->with([
    'not forging' => [['standby'], ['standby_claimed', 'standby_unranked']],
    'unclaimed' => [['unclaimed'], ['active_unclaimed', 'resigned', 'standby_unranked']],
    'not forging or unclaimed' => [['standby', 'unclaimed'], ['active_unclaimed', 'standby_claimed', 'resigned', 'standby_unranked']],
]);

it('should ignore the admin only not confirmed filter', function () {
    seedUserDelegates($this->user);

    $this->actingAs($this->user)
        ->get(route('delegates.index', ['filters' => ['not_confirmed', 'unclaimed']]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters', ['unclaimed'])
            ->where('delegates.meta.total', 3),
        );
});

it('should ignore unknown statuses and filters', function () {
    seedUserDelegates($this->user);

    $this->actingAs($this->user)
        ->get(route('delegates.index', ['status' => 'unknown', 'filters' => ['unknown']]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('status', null)
            ->where('filters', [])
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
