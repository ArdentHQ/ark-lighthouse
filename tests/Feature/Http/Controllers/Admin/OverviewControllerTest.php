<?php

declare(strict_types=1);

use App\Models\Delegate;
use App\Models\Release;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

it('should redirect guests to the login page', function () {
    $this->get(route('admin.overview'))
        ->assertRedirect(route('login'));
});

it('should forbid users without admin access', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.overview'))
        ->assertForbidden();
});

it('should show admins the empty state while no release is published', function () {
    Release::factory()->create();
    Delegate::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.overview'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/overview')
            ->where('activeSet', null)
            ->where('observedVersions', null)
            ->where('awaitingConfirmation', null),
        );
});

it('should preview the top ranked active delegates awaiting confirmation', function () {
    Release::factory()->published()->create();
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 5);

    foreach ([5, 3, 4, 2, 6] as $rank) {
        Delegate::factory()->create(['username' => "rank_{$rank}", 'rank' => $rank]);
    }
    Delegate::factory()->claimed()->notified()->create(['username' => 'rank_1', 'rank' => 1]);
    Delegate::factory()->resigned()->claimed()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.overview'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('awaitingConfirmation.delegates', 4)
            ->where('awaitingConfirmation.delegates.0.username', 'rank_1')
            ->where('awaitingConfirmation.delegates.0.status', 'active')
            ->where('awaitingConfirmation.delegates.0.is_claimed', true)
            ->where('awaitingConfirmation.delegates.0.is_notified', true)
            ->where('awaitingConfirmation.delegates.1.is_claimed', false)
            ->where('awaitingConfirmation.delegates.1.is_notified', false)
            ->where('awaitingConfirmation.delegates.3.username', 'rank_4')
            ->where('awaitingConfirmation.total', 5)
            ->where('awaitingConfirmation.unclaimed', 4),
        );
});

it('should show no delegates awaiting confirmation before the active set is synced', function () {
    Release::factory()->published()->create();
    Delegate::factory()->count(3)->create();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.overview'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('awaitingConfirmation.delegates', 0)
            ->where('awaitingConfirmation.total', 0)
            ->where('awaitingConfirmation.unclaimed', 0),
        );
});

it('should report the active set as unconfirmed with its unclaimed delegates', function () {
    Release::factory()->published()->create();
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 51);
    Delegate::factory()->count(2)->sequence(['rank' => 1], ['rank' => 2])->create();
    Delegate::factory()->claimed()->create(['rank' => 3]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.overview'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('activeSet', [
                'activeTotal' => 51,
                'confirmed' => 0,
                'majorityThreshold' => 26,
                'aboveMajority' => 0,
                'notConfirmed' => 51,
                'unclaimed' => 2,
            ])
            ->where('observedVersions', [
                'version' => null,
                'observed' => 0,
                'confirmedNotObserved' => 0,
                'observedNotConfirmed' => 0,
                'versionUnavailable' => 0,
            ]),
        );
});

it('should report an empty active set before the active delegate count is synced', function () {
    Release::factory()->published()->create();
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.overview'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('activeSet.activeTotal', 0)
            ->where('activeSet.majorityThreshold', 0)
            ->where('activeSet.notConfirmed', 0)
            ->where('activeSet.unclaimed', 0),
        );
});

it('should show the Figma sample stats when they are turned on locally', function () {
    Release::factory()->published()->create();
    app()->detectEnvironment(fn (): string => 'local');
    config(['app.adoption_overview_figma_sample_stats' => true]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.overview'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('activeSet.confirmed', 41)
            ->where('activeSet.aboveMajority', 15)
            ->where('activeSet.notConfirmed', 10)
            ->where('activeSet.unclaimed', 6)
            ->where('observedVersions.version', '3.6.2')
            ->where('observedVersions.observed', 34),
        );
});

it('should ignore the Figma sample stats outside the local environment', function () {
    Release::factory()->published()->create();
    config(['app.adoption_overview_figma_sample_stats' => true]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.overview'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('activeSet.confirmed', 0)
            ->where('observedVersions.version', null),
        );
});
