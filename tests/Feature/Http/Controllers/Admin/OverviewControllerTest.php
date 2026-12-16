<?php

declare(strict_types=1);

use App\Models\Delegate;
use App\Models\DelegateUpgrade;
use App\Models\Milestone;
use App\Models\Peer;
use App\Models\PeerUpgradeDay;
use App\Models\Release;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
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
            ->where('awaitingConfirmation', null)
            ->where('observed', null)
            ->where('networkStats', null)
            ->where('targetVersion', null)
            ->where('confirmationHistory', null),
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

it('should defer the adoption data while the page loads', function () {
    Release::factory()->published()->create(['version' => '3.6.2']);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.overview'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('targetVersion', '3.6.2')
            ->missing('activeSet')
            ->missing('awaitingConfirmation')
            ->missing('observed')
            ->missing('networkStats')
            ->missing('confirmationHistory')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->has('activeSet')
                ->has('awaitingConfirmation')
                ->has('observed')
                ->has('networkStats')
                ->has('confirmationHistory'),
            ),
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
        ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload
            ->has('awaitingConfirmation.delegates', 4)
            ->where('awaitingConfirmation.delegates.0.username', 'rank_1')
            ->where('awaitingConfirmation.delegates.0.status', 'active')
            ->where('awaitingConfirmation.delegates.0.is_claimed', true)
            ->where('awaitingConfirmation.delegates.0.is_notified', true)
            ->where('awaitingConfirmation.delegates.1.is_claimed', false)
            ->where('awaitingConfirmation.delegates.1.is_notified', false)
            ->where('awaitingConfirmation.delegates.3.username', 'rank_4')
            ->where('awaitingConfirmation.total', 5)
            ->where('awaitingConfirmation.unclaimed', 4)),
        );
});

it('should show no delegates awaiting confirmation before the active set is synced', function () {
    Release::factory()->published()->create();
    Delegate::factory()->count(3)->create();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.overview'))
        ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload
            ->has('awaitingConfirmation.delegates', 0)
            ->where('awaitingConfirmation.total', 0)
            ->where('awaitingConfirmation.unclaimed', 0)),
        );
});

it('should report the active set upgrades for the latest release', function () {
    Release::factory()->create(['version' => '3.7.0']);
    Release::factory()->published()->create(['version' => '3.5.0', 'published_at' => now()->subMonth()]);
    $release = Release::factory()->published()->create(['version' => '3.6.2']);
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 5);

    $upgraded = fn (array $attributes) => Delegate::factory()->claimed()->has(DelegateUpgrade::factory()->for($release, 'release'), 'upgrades')->create($attributes);
    $upgraded(['rank' => 1]);
    $upgraded(['rank' => 2]);
    $upgraded(['rank' => 3]);
    Delegate::factory()->create(['rank' => 4]);
    Delegate::factory()->claimed()->create(['rank' => 5]);
    $upgraded(['rank' => 6]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.overview'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload
            ->where('activeSet', [
                'activeTotal' => 5,
                'confirmed' => 3,
                'majorityThreshold' => 3,
                'aboveMajority' => 0,
                'notConfirmed' => 2,
                'unclaimed' => 1,
            ])
            ->where('awaitingConfirmation.total', 2)
            ->where('awaitingConfirmation.unclaimed', 1)
            ->where('awaitingConfirmation.delegates.0.rank', 4)),
        );
});

it('should report an empty active set before the active delegate count is synced', function () {
    Release::factory()->published()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.overview'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload
            ->where('activeSet.activeTotal', 0)
            ->where('activeSet.majorityThreshold', 0)
            ->where('activeSet.notConfirmed', 0)
            ->where('activeSet.unclaimed', 0)),
        );
});

it('should compare the versions observed on-chain for the active set against their upgrades', function () {
    Release::factory()->published()->create(['version' => '3.6.1', 'published_at' => now()->subMonth()]);
    $release = Release::factory()->published()->create(['version' => '3.6.2']);
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 8);
    $this->travelTo('2026-08-25 08:00:00');

    $upgraded = DelegateUpgrade::factory()->for($release, 'release');
    Delegate::factory()->observedOn('3.6.2')->has($upgraded, 'upgrades')->create(['rank' => 1]);
    Delegate::factory()->observedOn('3.6.2')->create(['rank' => 2]);
    Delegate::factory()->observedOn('3.6.1')->has($upgraded, 'upgrades')->create(['rank' => 3]);
    Delegate::factory()->has($upgraded, 'upgrades')->create(['rank' => 4]);
    Delegate::factory()->create(['rank' => 5]);
    Delegate::factory()->observedOn('3.6.1')->create(['rank' => 6]);
    Delegate::factory()->observedOn('3.5.0')->create(['rank' => 7]);
    Delegate::factory()->observedOn('3.6.2')->has($upgraded, 'upgrades')->create(['rank' => 8]);
    Delegate::factory()->observedOn('3.6.2')->create(['rank' => 9]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.overview'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload
            ->where('observed', [
                'version' => '3.6.2',
                'observed' => 2,
                'confirmedNotObserved' => 2,
                'observedNotConfirmed' => 1,
                'observedOutdated' => 2,
                'versionUnavailable' => 1,
                'observedAt' => '2026-08-25T08:00:00+00:00',
            ])),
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
        ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload
            ->where('networkStats', [
                'activeTotal' => 3,
                'claimedActive' => 2,
                'peers' => 5,
                'peersOnLatestVersion' => 3,
                'latestVersion' => '3.6.2',
            ])),
        );
});

it('should report no peers before the peers are synced', function () {
    Release::factory()->published()->create(['version' => '3.6.2']);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.overview'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload
            ->where('networkStats.peers', 0)
            ->where('networkStats.peersOnLatestVersion', 0)),
        );
});

it('should report the running total of active set confirmations for each day since publication', function () {
    $this->travelTo(now()->setDate(2026, 9, 5)->setTime(12, 0));
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 3);

    $release = Release::factory()->published()->create(['version' => '3.6.2', 'published_at' => now()->setDate(2026, 9, 2)->setTime(18, 0)]);
    $confirmedAt = fn (string $createdAt) => DelegateUpgrade::factory()->for($release, 'release')->state(['created_at' => $createdAt]);

    Delegate::factory()->claimed()->has($confirmedAt('2026-09-03 01:00:00'), 'upgrades')->create(['rank' => 1]);
    Delegate::factory()->claimed()->has($confirmedAt('2026-09-03 23:59:59'), 'upgrades')->create(['rank' => 2]);
    Delegate::factory()->claimed()->create(['rank' => 3]);
    Delegate::factory()->claimed()->has($confirmedAt('2026-09-03 10:00:00'), 'upgrades')->create(['rank' => 4]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.overview'))
        ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload
            ->where('confirmationHistory', [
                'version' => '3.6.2',
                'today' => '2026-09-05',
                'days' => [
                    ['date' => '2026-09-02', 'confirmed' => 0, 'peersUpgraded' => null],
                    ['date' => '2026-09-03', 'confirmed' => 2, 'peersUpgraded' => null],
                    ['date' => '2026-09-04', 'confirmed' => 2, 'peersUpgraded' => null],
                    ['date' => '2026-09-05', 'confirmed' => 2, 'peersUpgraded' => null],
                ],
                'estimatedActivation' => null,
            ])),
        );
});

it('should end the confirmation history on the day the whole active set confirmed', function () {
    $this->travelTo(now()->setDate(2026, 9, 10)->setTime(12, 0));
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 2);

    $release = Release::factory()->published()->create(['published_at' => now()->setDate(2026, 9, 2)->setTime(9, 0)]);
    $confirmedAt = fn (string $createdAt) => DelegateUpgrade::factory()->for($release, 'release')->state(['created_at' => $createdAt]);

    Delegate::factory()->claimed()->has($confirmedAt('2026-09-02 10:00:00'), 'upgrades')->create(['rank' => 1]);
    Delegate::factory()->claimed()->has($confirmedAt('2026-09-03 10:00:00'), 'upgrades')->create(['rank' => 2]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.overview'))
        ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload
            ->where('confirmationHistory.days', [
                ['date' => '2026-09-02', 'confirmed' => 1, 'peersUpgraded' => null],
                ['date' => '2026-09-03', 'confirmed' => 2, 'peersUpgraded' => null],
            ])),
        );
});

it('should report the daily average share of peers running the release and the current share for today', function () {
    $this->travelTo(now()->setDate(2026, 9, 5)->setTime(12, 0));

    $release = Release::factory()->published()->create(['version' => '3.6.2', 'published_at' => now()->setDate(2026, 9, 2)->setTime(18, 0)]);
    PeerUpgradeDay::factory()->for($release)->create(['date' => '2026-09-03', 'percentage' => 40.25]);
    PeerUpgradeDay::factory()->for($release)->create(['date' => '2026-09-04', 'percentage' => 61.5]);
    PeerUpgradeDay::factory()->for(Release::factory()->published()->create(['published_at' => now()->subYear()]))->create(['date' => '2026-09-02', 'percentage' => 90]);

    Peer::factory()->count(5)->create(['version' => '3.6.2']);
    Peer::factory()->count(3)->create(['version' => '3.5.0']);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.overview'))
        ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload
            ->where('confirmationHistory.days', [
                ['date' => '2026-09-02', 'confirmed' => 0, 'peersUpgraded' => null],
                ['date' => '2026-09-03', 'confirmed' => 0, 'peersUpgraded' => 40.3],
                ['date' => '2026-09-04', 'confirmed' => 0, 'peersUpgraded' => 61.5],
                ['date' => '2026-09-05', 'confirmed' => 0, 'peersUpgraded' => 62.5],
            ])),
        );
});

it('should estimate when the next milestone linked to the release activates', function () {
    fakeBlockRate(height: 30_000_000, forgedAt: 1_800_000_000, secondsPerBlock: 8.0);
    Milestone::factory()->create(['height' => 29_000_000]);
    Milestone::factory()->create(['height' => 30_000_450]);
    Milestone::factory()->create(['height' => 31_000_000]);

    $release = Release::factory()->published()->create();
    $release->milestones()->attach([29_000_000, 30_000_450, 31_000_000]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.overview'))
        ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload
            ->where('confirmationHistory.estimatedActivation', '2027-01-15T09:00:00+00:00')),
        );
});

it('should not estimate the activation while the network cannot be reached', function () {
    Http::fake([nodeUrl('*') => Http::response(status: 500)]);
    Milestone::factory()->create(['height' => 31_000_000]);

    Release::factory()->published()->create()->milestones()->attach(31_000_000);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.overview'))
        ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload
            ->where('confirmationHistory.estimatedActivation', null)),
        );
});
