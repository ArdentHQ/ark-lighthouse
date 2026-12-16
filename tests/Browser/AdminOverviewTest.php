<?php

declare(strict_types=1);

use App\Models\Delegate;
use App\Models\Milestone;
use App\Models\Peer;
use App\Models\Release;
use App\Networks\Network;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Number;

/**
 * An admin DeveloperSeeder creates.
 */
const OVERVIEW_ADMIN_EMAIL = 'rok@ardenthq.com';

const OVERVIEW_CHART = 'section[aria-labelledby="confirmations-since-publication-heading"]';

/**
 * The line under the chart with the running total of confirmations.
 */
const OVERVIEW_CHART_LEGEND = OVERVIEW_CHART.' p:has-text("Active set confirmed")';

/**
 * DelegateSeeder keeps the active set size in the cache, which the array store
 * forgets between tests, so each test restores it to keep the top ranks active.
 */
beforeEach(function (): void {
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, config()->integer('services.ark.active_set_size'));
});

/**
 * The stat with the given label in the network stats strip.
 */
function overviewStat(string $label): string
{
    return "dl > div:has(> dt:text-is(\"{$label}\"))";
}

/**
 * The published release ReleaseSeeder creates.
 */
function overviewRelease(): Release
{
    return Release::latestPublished() ?? throw new LogicException('ReleaseSeeder publishes a release.');
}

/**
 * State: DelegateSeeder's claims on the active set and PeerSeeder's peers, most
 * of them on ReleaseSeeder's release.
 */
it('shows the seeded claimed delegates and peers in the stats strip', function (int $width): void {
    $release = overviewRelease();
    $activeTotal = Delegate::activeCount();
    $claimedActive = Delegate::query()->active()->claimed()->count();
    $peers = Peer::query()->count();
    $peersOnLatestVersion = Peer::query()->where('version', $release->version)->count();
    $software = app(Network::class)->nodeSoftwareName();

    signInAs($width, OVERVIEW_ADMIN_EMAIL)
        ->navigate(route('admin.overview'))
        ->assertSeeIn(overviewStat('Claimed active '.delegateTermPlural()), "{$claimedActive} of {$activeTotal}")
        ->assertSeeIn(overviewStat('Network peers'), number_format($peers))
        ->assertSeeIn(overviewStat('Peers on latest version'), "{$software} {$release->version}")
        ->assertSeeIn(overviewStat('Peers on latest version'), number_format($peersOnLatestVersion).' of '.number_format($peers).' peers')
        ->assertNoJavaScriptErrors();
})->with('widths');

/**
 * State: DelegateUpgradeSeeder's confirmations of ReleaseSeeder's release on
 * the top claimed active delegates.
 */
it('charts the seeded confirmations since the release was published', function (int $width): void {
    $release = overviewRelease();
    $activeTotal = Delegate::activeCount();
    $confirmed = Delegate::query()->active()->upgradedTo($release)->count();
    $software = app(Network::class)->nodeSoftwareName();
    $publishedOn = $release->published_at?->format('j M');
    $peers = Peer::countOnVersion($release->version);
    $peersUpgraded = Number::percentage($peers['upgraded'] / $peers['peers'] * 100, maxPrecision: 1);

    signInAs($width, OVERVIEW_ADMIN_EMAIL)
        ->navigate(route('admin.overview'))
        ->assertVisible(OVERVIEW_CHART." [role=\"img\"][aria-label=\"{$confirmed} of {$activeTotal} active ".delegateTermPlural()." confirmed {$software} {$release->version} since {$publishedOn}. {$peersUpgraded} of peers run it.\"]")
        ->assertSeeIn(OVERVIEW_CHART_LEGEND, "{$confirmed} of {$activeTotal}")
        ->assertSeeIn(OVERVIEW_CHART, 'majority of the active set')
        ->assertNoJavaScriptErrors();
})->with('widths');

/**
 * State: MilestoneFactory adds a milestone 2,000 blocks above the faked chain
 * height to ReleaseSeeder's release, so at 8 seconds a block it activates
 * 16,000 seconds after the last block was forged.
 */
it('shows when the seeded release\'s next milestone is estimated to activate', function (int $width): void {
    fakeBlockRate(height: 30_000_000, forgedAt: 1_800_000_000, secondsPerBlock: 8.0);
    Milestone::factory()->create(['height' => 30_002_000]);
    overviewRelease()->milestones()->attach(30_002_000);

    $activatesAt = CarbonImmutable::createFromTimestampUTC(1_800_016_000)->format('j M, H:i');

    signInAs($width, OVERVIEW_ADMIN_EMAIL)
        ->navigate(route('admin.overview'))
        ->assertSeeIn(OVERVIEW_CHART, "Estimated activation {$activatesAt} UTC")
        ->assertSeeIn(OVERVIEW_CHART, 'ETA')
        ->assertNoJavaScriptErrors();
})->with('widths');

/**
 * State: the node refuses every connection and no peers were ever synced,
 * while ReleaseSeeder's release still has a milestone to estimate.
 */
it('shows empty stats and no activation estimate while the network is unreachable', function (int $width): void {
    Http::fake(fn () => Http::failedConnection());
    Peer::query()->delete();
    Milestone::factory()->create(['height' => 30_002_000]);
    overviewRelease()->milestones()->attach(30_002_000);

    signInAs($width, OVERVIEW_ADMIN_EMAIL)
        ->navigate(route('admin.overview'))
        ->assertSee('Adoption Overview')
        ->assertSeeIn(overviewStat('Network peers'), 'N/A')
        ->assertSeeIn(overviewStat('Peers on latest version'), 'N/A')
        ->assertVisible(OVERVIEW_CHART_LEGEND)
        ->assertDontSeeIn(OVERVIEW_CHART, 'Estimated activation')
        ->assertNoJavaScriptErrors();
})->with('widths');
