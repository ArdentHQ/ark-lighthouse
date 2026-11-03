<?php

declare(strict_types=1);

use App\Enums\ReleaseType;
use App\Models\Delegate;
use App\Models\Milestone;
use App\Models\Release;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

it('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

it('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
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

it('shows no upgrade to users without delegates', function () {
    Release::factory()->published()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('upgrade', null));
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
    Delegate::factory()->claimed($user)->create(['username' => 'standby', 'rank' => null]);
    Delegate::factory()->claimed($user)->create(['username' => 'backup', 'rank' => 239])
        ->upgrades()->create(['release_id' => $release->id]);
    Delegate::factory()->claimed($user)->create(['username' => 'forger', 'rank' => 4]);
    Delegate::factory()->claimed()->create(['username' => 'someone_else', 'rank' => 1]);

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
                ['username' => 'forger', 'rank' => 4, 'isUpdated' => false],
                ['username' => 'standby', 'rank' => null, 'isUpdated' => false],
                ['username' => 'backup', 'rank' => 239, 'isUpdated' => true],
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
    Http::fake(['api.ark.io/*' => Http::response(status: 500)]);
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

it('hides the upgrade once every delegate confirmed it', function () {
    $user = User::factory()->create();
    $release = Release::factory()->published()->create();
    Delegate::factory()->claimed($user)->create()->upgrades()->create(['release_id' => $release->id]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('upgrade', null));
});

it('lists the user\'s delegates by rank with the newest release each confirmed', function () {
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 51);
    config(['services.ark.explorer_url' => 'https://live.arkscan.io']);
    $user = User::factory()->create();
    $newer = Release::factory()->published()->create(['version' => '3.6.2', 'published_at' => now()->subDay()]);
    $older = Release::factory()->published()->create(['version' => '3.6.1', 'published_at' => now()->subWeek()]);
    $draft = Release::factory()->create(['version' => '3.7.0']);
    $forger = Delegate::factory()->claimed($user)->create(['username' => 'forger', 'rank' => 4, 'address' => 'AForger']);
    $forger->upgrades()->create(['release_id' => $newer->id]);
    $forger->upgrades()->create(['release_id' => $older->id]);
    Delegate::factory()->claimed($user)->create(['username' => 'backup', 'rank' => 239, 'address' => 'ABackup'])
        ->upgrades()->create(['release_id' => $older->id]);
    Delegate::factory()->claimed($user)->create(['username' => 'unranked', 'rank' => null, 'address' => 'AUnranked'])
        ->upgrades()->create(['release_id' => $draft->id]);
    Delegate::factory()->claimed()->create(['username' => 'someone_else', 'rank' => 1]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('latestVersion', '3.6.2')
            ->where('delegates', [
                ['username' => 'forger', 'rank' => 4, 'status' => 'active', 'explorer_url' => 'https://live.arkscan.io/addresses/AForger', 'confirmed_version' => '3.6.2'],
                ['username' => 'backup', 'rank' => 239, 'status' => 'standby', 'explorer_url' => 'https://live.arkscan.io/addresses/ABackup', 'confirmed_version' => '3.6.1'],
                ['username' => 'unranked', 'rank' => null, 'status' => 'standby', 'explorer_url' => 'https://live.arkscan.io/addresses/AUnranked', 'confirmed_version' => null],
            ]),
        );
});

it('has no latest version while nothing is published', function () {
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create(['username' => 'forger']);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('latestVersion', null)
            ->where('delegates.0.confirmed_version', null));
});
