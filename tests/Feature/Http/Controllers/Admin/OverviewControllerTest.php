<?php

declare(strict_types=1);

use App\Models\Delegate;
use App\Models\DelegateUpgrade;
use App\Models\Peer;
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
            ->where('awaitingConfirmation', null)
            ->where('networkStats', null)
            ->where('targetVersion', null),
        );
});

it('should target the latest published release version', function () {
    Release::factory()->published()->create(['version' => '3.6.1', 'published_at' => now()->subWeek()]);
    Release::factory()->published()->create(['version' => '3.6.2', 'published_at' => now()->subDay()]);
    Release::factory()->create(['version' => '3.7.0']);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.overview'))
        ->assertInertia(fn (Assert $page) => $page->where('targetVersion', '3.6.2'));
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

it('should report the active set upgrades and observed versions for the latest release', function () {
    Release::factory()->create(['version' => '3.7.0']);
    Release::factory()->published()->create(['version' => '3.5.0', 'published_at' => now()->subMonth()]);
    $release = Release::factory()->published()->create(['version' => '3.6.2']);
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 5);

    $upgraded = fn (array $attributes) => Delegate::factory()->claimed()->has(DelegateUpgrade::factory()->for($release, 'release'), 'upgrades')->create($attributes);
    $upgraded(['rank' => 1, 'observed_version' => '3.6.2']);
    $upgraded(['rank' => 2, 'observed_version' => '3.5.0']);
    $upgraded(['rank' => 3, 'observed_version' => null]);
    Delegate::factory()->create(['rank' => 4, 'observed_version' => '3.6.2']);
    Delegate::factory()->claimed()->create(['rank' => 5, 'observed_version' => null]);
    $upgraded(['rank' => 6, 'observed_version' => '3.6.2']);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.overview'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('activeSet', [
                'activeTotal' => 5,
                'confirmed' => 3,
                'majorityThreshold' => 3,
                'aboveMajority' => 0,
                'notConfirmed' => 2,
                'unclaimed' => 1,
            ])
            ->where('observedVersions', [
                'version' => '3.6.2',
                'observed' => 2,
                'confirmedNotObserved' => 2,
                'observedNotConfirmed' => 1,
                'versionUnavailable' => 2,
            ])
            ->where('awaitingConfirmation.total', 2)
            ->where('awaitingConfirmation.unclaimed', 1)
            ->where('awaitingConfirmation.delegates.0.rank', 4),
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

it('should report the claimed active delegates and the peers on the latest release', function () {
    Release::factory()->published()->create(['version' => '3.5.0', 'published_at' => now()->subMonth()]);
    Release::factory()->published()->create(['version' => '3.6.2']);
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 3);

    Delegate::factory()->claimed()->create(['rank' => 1]);
    Delegate::factory()->claimed()->create(['rank' => 2]);
    Delegate::factory()->create(['rank' => 3]);
    Delegate::factory()->claimed()->create(['rank' => 4]);

    Peer::factory()->count(3)->create(['version' => '3.6.2']);
    Peer::factory()->count(2)->create(['version' => '3.5.0']);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.overview'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('networkStats', [
                'activeTotal' => 3,
                'claimedActive' => 2,
                'peers' => 5,
                'peersOnLatestVersion' => 3,
                'latestVersion' => '3.6.2',
            ]),
        );
});

it('should report no peers before the peers are synced', function () {
    Release::factory()->published()->create(['version' => '3.6.2']);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.overview'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('networkStats.peers', 0)
            ->where('networkStats.peersOnLatestVersion', 0),
        );
});
