<?php

declare(strict_types=1);

use App\Enums\ReleaseType;
use App\Models\Delegate;
use App\Models\Milestone;
use App\Models\NewsPost;
use App\Models\Release;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Fixtures\TestDelegate;

it('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

it('authenticated users can visit the dashboard', function () {
    $user = User::factory()->withDelegate()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

it('sends admins to the adoption overview', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('dashboard'))
        ->assertRedirect(route('admin.overview'));
});

it('shows no upgrade when nothing is published', function () {
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create();
    Release::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->component('dashboard')->where('upgrade', null));
});

it('sends users without a claimed delegate to the delegate list', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertRedirect(route('delegates.index'));
});

it('shows the latest release with the delegates still to confirm it listed first', function () {
    fakeBlockRate(height: 30_000_000, forgedAt: 1_800_000_000, secondsPerBlock: 8.0);
    $user = User::factory()->create();
    Release::factory()->published()->create(['published_at' => now()->subWeek()]);
    $release = Release::factory()->published()->create([
        'version' => '3.6.2',
        'title' => 'Block serialisation v3',
        'type' => ReleaseType::NetworkUpgrade,
        'github_url' => 'https://github.com/ArkEcosystem/core/releases/tag/3.6.2',
        'notes' => 'Upgrade **before** the milestone.',
        'changelog' => '- Faster sync',
    ]);
    Milestone::factory()->create(['height' => 30_002_000]);
    Milestone::factory()->create(['height' => 30_000_800]);
    $release->milestones()->attach([30_002_000, 30_000_800]);
    $standby = Delegate::factory()->claimed($user)->create([...TestDelegate::Charlie->attributes(), 'rank' => null]);
    $backup = Delegate::factory()->claimed($user)->create([...TestDelegate::Bravo->attributes(), 'rank' => 239]);
    $backup->upgrades()->create(['release_id' => $release->id]);
    $forger = Delegate::factory()->claimed($user)->create([...TestDelegate::Alpha->attributes(), 'rank' => 4]);
    Delegate::factory()->claimed()->create([...TestDelegate::Delta->attributes(), 'rank' => 1]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('upgrade.release', [
                'id' => $release->id,
                'version' => '3.6.2',
                'title' => 'Block serialisation v3',
                'type' => 'network_upgrade',
                'githubUrl' => 'https://github.com/ArkEcosystem/core/releases/tag/3.6.2',
                'notesHtml' => "<p>Upgrade <strong>before</strong> the milestone.</p>\n",
                'changelogHtml' => "<ul>\n<li>Faster sync</li>\n</ul>\n",
            ])
            ->where('upgrade.activation', [
                'height' => 30_000_800,
                'activatesAt' => CarbonImmutable::createFromTimestampUTC(1_800_006_400)->toIso8601String(),
            ])
            ->where('upgrade.delegates', [
                ['username' => $forger->username, 'address' => $forger->address, 'rank' => 4, 'isUpdated' => false],
                ['username' => $standby->username, 'address' => $standby->address, 'rank' => null, 'isUpdated' => false],
                ['username' => $backup->username, 'address' => $backup->address, 'rank' => 239, 'isUpdated' => true],
            ]),
        );
});

it('shows no activation for a release without milestones', function () {
    fakeBlockRate();
    $user = User::factory()->create();
    Release::factory()->published()->create();
    Delegate::factory()->claimed($user)->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('upgrade.activation', null));
});

it('shows no activation when the network cannot be reached', function () {
    Http::fake([nodeUrl('*') => Http::response(status: 500)]);
    $user = User::factory()->create();
    $release = Release::factory()->published()->create();
    Milestone::factory()->create(['height' => 30_000_800]);
    $release->milestones()->attach([30_000_800]);
    Delegate::factory()->claimed($user)->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('upgrade.activation', null));
});

it('hides the upgrade once a single delegate confirmed it', function () {
    $user = User::factory()->create();
    $release = Release::factory()->published()->create();
    Delegate::factory()->claimed($user)->create()->upgrades()->create(['release_id' => $release->id]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('upgrade', null));
});

it('lets the user edit the update status of the latest release once every delegate confirmed it', function () {
    $user = User::factory()->create();
    $release = Release::factory()->published()->create();
    $delegate = Delegate::factory()->claimed($user)->create(['rank' => 7]);
    $delegate->upgrades()->create(['release_id' => $release->id]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('earlierReleases.0.id', $release->id)
            ->where('earlierReleases.0.updateStatus', [
                'activation' => null,
                'delegates' => [
                    ['username' => $delegate->username, 'address' => $delegate->address, 'rank' => 7, 'isUpdated' => true],
                ],
            ]));
});

it('shows the activation of a release in its update status', function () {
    fakeBlockRate(height: 30_000_000, forgedAt: 1_800_000_000, secondsPerBlock: 8.0);
    $user = User::factory()->create();
    $release = Release::factory()->published()->create();
    Milestone::factory()->create(['height' => 30_002_000]);
    Milestone::factory()->create(['height' => 30_000_800]);
    $release->milestones()->attach([30_002_000, 30_000_800]);
    Delegate::factory()->claimed($user)->create()->upgrades()->create(['release_id' => $release->id]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('earlierReleases.0.updateStatus.activation', [
            'height' => 30_000_800,
            'activatesAt' => CarbonImmutable::createFromTimestampUTC(1_800_006_400)->toIso8601String(),
        ]));
});

it('has no update status to edit for an earlier release', function () {
    $user = User::factory()->create();
    $previous = Release::factory()->published()->create(['published_at' => now()->subDay()]);
    $latest = Release::factory()->published()->create(['published_at' => now()]);
    $delegate = Delegate::factory()->claimed($user)->create();
    $delegate->upgrades()->create(['release_id' => $previous->id]);
    $delegate->upgrades()->create(['release_id' => $latest->id]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('earlierReleases.1.id', $previous->id)
            ->where('earlierReleases.1.updateStatus', null));
});

it('lets the user edit the update status of every delegate once all of them confirmed the latest release', function () {
    $user = User::factory()->create();
    $release = Release::factory()->published()->create();
    $alpha = Delegate::factory()->claimed($user)->create([...TestDelegate::Alpha->attributes(), 'rank' => 4]);
    $bravo = Delegate::factory()->claimed($user)->create([...TestDelegate::Bravo->attributes(), 'rank' => 239]);
    $alpha->upgrades()->create(['release_id' => $release->id]);
    $bravo->upgrades()->create(['release_id' => $release->id]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('upgrade', null)
            ->where('earlierReleases.0.id', $release->id)
            ->where('earlierReleases.0.updateStatus.delegates', [
                ['username' => $alpha->username, 'address' => $alpha->address, 'rank' => 4, 'isUpdated' => true],
                ['username' => $bravo->username, 'address' => $bravo->address, 'rank' => 239, 'isUpdated' => true],
            ]),
        );
});

it('lists the user\'s delegates by rank with the newest release each confirmed', function () {
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 51);
    config(['services.ark.explorer_url' => 'https://live.arkscan.io']);
    $user = User::factory()->create();
    $newer = Release::factory()->published()->create(['version' => '3.6.2', 'published_at' => now()->subDay()]);
    $older = Release::factory()->published()->create(['version' => '3.6.1', 'published_at' => now()->subWeek()]);
    $draft = Release::factory()->create(['version' => '3.7.0']);
    $forger = Delegate::factory()->claimed($user)->create([...TestDelegate::Alpha->attributes(), 'rank' => 4]);
    $forger->upgrades()->create(['release_id' => $newer->id]);
    $forger->upgrades()->create(['release_id' => $older->id]);
    $backup = Delegate::factory()->claimed($user)->create([...TestDelegate::Bravo->attributes(), 'rank' => 239]);
    $backup->upgrades()->create(['release_id' => $older->id]);
    $unranked = Delegate::factory()->claimed($user)->create([...TestDelegate::Charlie->attributes(), 'rank' => null]);
    $unranked->upgrades()->create(['release_id' => $draft->id]);
    Delegate::factory()->claimed()->create([...TestDelegate::Delta->attributes(), 'rank' => 1]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('latestVersion', '3.6.2')
            ->where('delegates', [
                ['username' => $forger->username, 'address' => $forger->address, 'rank' => 4, 'status' => 'active', 'explorer_url' => 'https://live.arkscan.io/addresses/'.$forger->address, 'confirmed_version' => '3.6.2'],
                ['username' => $backup->username, 'address' => $backup->address, 'rank' => 239, 'status' => 'standby', 'explorer_url' => 'https://live.arkscan.io/addresses/'.$backup->address, 'confirmed_version' => '3.6.1'],
                ['username' => $unranked->username, 'address' => $unranked->address, 'rank' => null, 'status' => 'standby', 'explorer_url' => 'https://live.arkscan.io/addresses/'.$unranked->address, 'confirmed_version' => null],
            ]),
        );
});

it('has no latest version while nothing is published', function () {
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create(TestDelegate::Alpha->attributes());

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('latestVersion', null)
            ->where('delegates.0.confirmed_version', null));
});

it('shows the latest blog article only', function () {
    NewsPost::factory()->create(['title' => 'Older article', 'published_at' => now()->subWeek()]);
    $article = NewsPost::factory()->create([
        'title' => 'Mainsail Hardens Up',
        'body' => 'Crash-safe consensus.',
        'url' => 'https://arkscic.com/blog/mainsail-hardens-up',
        'image_url' => 'https://arkscic.com/storage/765/mainsail-hardens-up.png',
        'reading_minutes' => 4,
        'published_at' => now()->subDay(),
    ]);

    $this->actingAs(User::factory()->withDelegate()->create())
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('news.blog.url', 'https://arkscic.com/blog')
            ->where('news.blog.post', [
                'title' => 'Mainsail Hardens Up',
                'body' => 'Crash-safe consensus.',
                'url' => 'https://arkscic.com/blog/mainsail-hardens-up',
                'image_url' => 'https://arkscic.com/storage/765/mainsail-hardens-up.png',
                'reading_minutes' => 4,
                'published_at' => $article->published_at->toIso8601String(),
            ])
            ->missing('news.x'));
});

it('shows no blog article when none is stored', function () {
    $this->actingAs(User::factory()->withDelegate()->create())
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('news.blog.post', null)
            ->missing('news.x'));
});

it('lists the node guides', function () {
    Release::factory()->published()->create(['github_url' => 'https://github.com/ArkEcosystem/core/releases/tag/3.6.2']);

    $guides = config()->array('networks.'.config()->string('networks.profile').'.node_guides');

    $this->actingAs(User::factory()->withDelegate()->create())
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('news.guides', $guides));
});

it('lists the milestones of published releases with the upcoming ones nearest first', function () {
    fakeBlockRate(height: 30_000_000, forgedAt: 1_800_000_000, secondsPerBlock: 8.0);
    fakeForgedBlock(height: 29_990_000, forgedAt: 1_799_920_000);
    fakeForgedBlock(height: 29_000_000, forgedAt: 1_792_000_000);
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create();
    $upcoming = Release::factory()->published()->create([
        'version' => '3.6.7',
        'title' => 'Block serialisation v3',
        'notes' => "Blocks use the **v3** header.\n\nMore details.",
    ]);
    $reached = Release::factory()->published()->create(['version' => '3.6.3', 'title' => 'Vote weighting', 'notes' => 'Weights votes.']);
    $draft = Release::factory()->create();
    Milestone::factory()->create(['height' => 30_010_000]);
    Milestone::factory()->create(['height' => 30_000_800]);
    Milestone::factory()->create(['height' => 29_990_000]);
    Milestone::factory()->create(['height' => 29_000_000]);
    Milestone::factory()->create(['height' => 30_005_000]);
    Milestone::factory()->create(['height' => 30_020_000]);
    $upcoming->milestones()->attach([30_010_000, 30_000_800]);
    $reached->milestones()->attach([29_000_000, 29_990_000]);
    $draft->milestones()->attach([30_005_000]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('milestones', [
            [
                'height' => 30_000_800,
                'version' => '3.6.7',
                'title' => 'Block serialisation v3',
                'summary' => 'Blocks use the v3 header.',
                'activatesAt' => CarbonImmutable::createFromTimestampUTC(1_800_006_400)->toIso8601String(),
                'isReached' => false,
            ],
            [
                'height' => 30_010_000,
                'version' => '3.6.7',
                'title' => 'Block serialisation v3',
                'summary' => 'Blocks use the v3 header.',
                'activatesAt' => CarbonImmutable::createFromTimestampUTC(1_800_080_000)->toIso8601String(),
                'isReached' => false,
            ],
            [
                'height' => 29_990_000,
                'version' => '3.6.3',
                'title' => 'Vote weighting',
                'summary' => 'Weights votes.',
                'activatesAt' => CarbonImmutable::createFromTimestampUTC(1_799_920_000)->toIso8601String(),
                'isReached' => true,
            ],
            [
                'height' => 29_000_000,
                'version' => '3.6.3',
                'title' => 'Vote weighting',
                'summary' => 'Weights votes.',
                'activatesAt' => CarbonImmutable::createFromTimestampUTC(1_792_000_000)->toIso8601String(),
                'isReached' => true,
            ],
        ]));
});

it('lists at most five milestones', function () {
    fakeBlockRate(height: 30_000_000);
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create();
    $release = Release::factory()->published()->create();
    $heights = [30_000_100, 30_000_200, 30_000_300, 30_000_400, 30_000_500, 30_000_600];
    foreach ($heights as $height) {
        Milestone::factory()->create(['height' => $height]);
    }
    $release->milestones()->attach($heights);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('milestones', 5)
            ->where('milestones.4.height', 30_000_500));
});

it('lists milestones by height without times when the network cannot be reached', function () {
    Http::fake([nodeUrl('*') => Http::response(status: 500)]);
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create();
    $release = Release::factory()->published()->create();
    Milestone::factory()->create(['height' => 30_000_800]);
    Milestone::factory()->create(['height' => 29_000_000]);
    $release->milestones()->attach([30_000_800, 29_000_000]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('milestones.0.height', 29_000_000)
            ->where('milestones.0.activatesAt', null)
            ->where('milestones.0.isReached', false)
            ->where('milestones.1.height', 30_000_800));
});

it('lists no milestones when no published release has one', function () {
    fakeBlockRate();
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create();
    Release::factory()->published()->create();
    Milestone::factory()->create(['height' => 30_000_800]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('milestones', []));
});

it('lists the published releases before the latest one, most recent first', function () {
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create();
    $older = Release::factory()->published()->create(['version' => '3.5.8', 'title' => 'Network upgrade groundwork', 'published_at' => now()->subDays(20)]);
    $previous = Release::factory()->published()->create(['version' => '3.6.0', 'title' => 'Core preparation', 'published_at' => now()->subDays(10)]);
    Release::factory()->published()->create(['version' => '3.6.2', 'published_at' => now()]);
    Release::factory()->create(['version' => '3.7.0']);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('earlierReleases', [
            [
                'id' => $previous->id,
                'version' => '3.6.0',
                'title' => 'Core preparation',
                'githubUrl' => $previous->github_url,
                'updateStatus' => null,
            ],
            [
                'id' => $older->id,
                'version' => '3.5.8',
                'title' => 'Network upgrade groundwork',
                'githubUrl' => $older->github_url,
                'updateStatus' => null,
            ],
        ]));
});

it('lists the latest release first once every delegate is updated to it', function () {
    $user = User::factory()->create();
    $previous = Release::factory()->published()->create(['version' => '3.6.0', 'published_at' => now()->subDays(10)]);
    $latest = Release::factory()->published()->create(['version' => '3.6.2', 'published_at' => now()]);
    Delegate::factory()->claimed($user)->create()->upgrades()->create(['release_id' => $latest->id]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('upgrade', null)
            ->has('earlierReleases', 2)
            ->where('earlierReleases.0.id', $latest->id)
            ->where('earlierReleases.1.id', $previous->id));
});

it('lists at most five earlier releases', function () {
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create();
    foreach (range(1, 7) as $daysAgo) {
        Release::factory()->published()->create(['published_at' => now()->subDays($daysAgo)]);
    }

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->has('earlierReleases', 5));
});

it('lists no earlier releases while only one release is published', function () {
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create();
    Release::factory()->published()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('earlierReleases', []));
});
