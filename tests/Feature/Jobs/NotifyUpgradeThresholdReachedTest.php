<?php

declare(strict_types=1);

use App\Enums\NotificationKind;
use App\Enums\ReleaseType;
use App\Jobs\NotifyUpgradeThresholdReached;
use App\Models\Delegate;
use App\Models\DelegateUpgrade;
use App\Models\Milestone;
use App\Models\Release;
use App\Models\User;
use App\Notifications\CenterNotification;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

/**
 * A network upgrade activating at a milestone above the chain height of 30,000,000.
 *
 * @param  array<string, mixed>  $attributes
 */
function upcomingNetworkUpgrade(array $attributes = [], int $milestoneHeight = 30_021_600): Release
{
    Http::preventStrayRequests();
    fakeBlockRate(height: 30_000_000);

    $release = Release::factory()->published()->create(['type' => ReleaseType::NetworkUpgrade, 'version' => '3.7.0', ...$attributes]);
    $release->milestones()->attach(Milestone::factory()->create(['height' => $milestoneHeight])->height);

    return $release;
}

/**
 * Rank the given number of active delegates confirmed upgrading to the release.
 */
function confirmUpgrades(Release $release, int $count, int $activeCount = 6): void
{
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, $activeCount);

    Delegate::factory()
        ->count($count)
        ->sequence(fn ($sequence) => ['rank' => $sequence->index + 1])
        ->has(DelegateUpgrade::factory()->for($release), 'upgrades')
        ->create();
}

it('should tell every delegate owner once more than two thirds of the active set upgraded', function () {
    $release = upcomingNetworkUpgrade();
    confirmUpgrades($release, 5);
    $owner = User::factory()->create();
    Delegate::factory()->claimed($owner)->create(['rank' => 50]);
    $unverified = User::factory()->unverified()->create();
    Delegate::factory()->claimed($unverified)->create(['rank' => 51]);
    Notification::fake();

    NotifyUpgradeThresholdReached::dispatchSync();

    Notification::assertSentTo($owner, CenterNotification::class, fn (CenterNotification $notification): bool => $notification->kind === NotificationKind::UpgradeThresholdReached
        && $notification->message === '5 of 6 active delegates are on Core 3.7.0. The network upgrade has enough support to activate.');
    Notification::assertNotSentTo($unverified, CenterNotification::class);
    expect($release->fresh()->upgrade_threshold_notified_at)->not->toBeNull();
});

it('should not tell owners while two thirds of the active set or fewer upgraded', function () {
    $release = upcomingNetworkUpgrade();
    confirmUpgrades($release, 4);
    Delegate::factory()->claimed()->create(['rank' => 50]);
    Notification::fake();

    NotifyUpgradeThresholdReached::dispatchSync();

    Notification::assertNothingSent();
    expect($release->fresh()->upgrade_threshold_notified_at)->toBeNull();
});

it('should not tell owners about the same release twice', function () {
    $release = upcomingNetworkUpgrade(['upgrade_threshold_notified_at' => now()]);
    confirmUpgrades($release, 6);
    Delegate::factory()->claimed()->create(['rank' => 50]);
    Notification::fake();

    NotifyUpgradeThresholdReached::dispatchSync();

    Notification::assertNothingSent();
});

it('should not tell owners about releases that need no network support', function (array $attributes, int $milestoneHeight) {
    $release = upcomingNetworkUpgrade($attributes, $milestoneHeight);
    confirmUpgrades($release, 6);
    Delegate::factory()->claimed()->create(['rank' => 50]);
    Notification::fake();

    NotifyUpgradeThresholdReached::dispatchSync();

    Notification::assertNothingSent();
})->with([
    'regular release' => [['type' => ReleaseType::Regular], 30_021_600],
    'draft release' => [['published_at' => null], 30_021_600],
    'milestone already reached' => [[], 29_999_000],
]);

it('should not tell owners before the active set is known', function () {
    $release = upcomingNetworkUpgrade();
    confirmUpgrades($release, 6, activeCount: 0);
    Delegate::factory()->claimed()->create();
    Notification::fake();

    NotifyUpgradeThresholdReached::dispatchSync();

    Notification::assertNothingSent();
});

it('should wait for the network when the chain height is unknown', function () {
    Http::preventStrayRequests();
    Http::fake(['api.ark.io/api/blocks/last' => Http::response(status: 503)]);
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 6);
    Delegate::factory()->claimed()->create();
    Notification::fake();

    NotifyUpgradeThresholdReached::dispatchSync();

    Notification::assertNothingSent();
});

it('should not count notifying as an edit of the release', function () {
    $this->freezeSecond();
    $release = upcomingNetworkUpgrade(['updated_at' => now()->subDay()]);
    confirmUpgrades($release, 5);
    Notification::fake();

    NotifyUpgradeThresholdReached::dispatchSync();

    expect($release->fresh()->updated_at)->toEqual(now()->subDay());
});

it('should be scheduled to run every fifteen minutes', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn (Event $event): bool => $event->description === NotifyUpgradeThresholdReached::class);

    expect($event?->expression)->toBe('*/15 * * * *');
});
