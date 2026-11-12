<?php

declare(strict_types=1);

use App\Enums\ReleaseType;
use App\Jobs\NotifyDelegatesOfRelease;
use App\Models\Delegate;
use App\Models\Milestone;
use App\Models\Release;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => fakeBlockRate(height: 30_000_000));

it('should redirect guests to the login page', function () {
    $this->get(route('admin.releases'))
        ->assertRedirect(route('login'));
});

it('should forbid users without admin access', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.releases'))
        ->assertForbidden();
});

it('should show admins the release stats for the active set without a release', function () {
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 51);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.releases'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/releases')
            ->where('stats', [
                'latestVersion' => null,
                'activeCount' => 51,
                'upgraded' => 0,
                'notUpgraded' => 51,
                'claimed' => 0,
                'nextActivation' => null,
            ]),
        );
});

it('should report an empty active set before delegates are synced', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.releases'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('stats.activeCount', 0)
            ->where('stats.notUpgraded', 0),
        );
});

it('should count the claimed delegates in the active set', function () {
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 2);
    Delegate::factory()->claimed()->create(['rank' => 1]);
    Delegate::factory()->create(['rank' => 2]);
    Delegate::factory()->claimed()->create(['rank' => 3]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.releases'))
        ->assertInertia(fn (Assert $page) => $page->where('stats.claimed', 1));
});

it('should offer to email claimed delegates that have not resigned', function () {
    Delegate::factory()->count(2)->claimed()->create();
    Delegate::factory()->resigned()->claimed()->create();
    Delegate::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.releases'))
        ->assertInertia(fn (Assert $page) => $page->where('verifiedDelegateCount', 2));
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function releasePayload(array $overrides = []): array
{
    return [
        'github_url' => 'https://github.com/ArkEcosystem/core/releases/tag/3.6.2',
        'version' => '3.6.2',
        'title' => 'Core release v3.6.2',
        'type' => ReleaseType::Regular->value,
        'notes' => 'Please update before the weekend.',
        'notify_delegates' => true,
        'milestone_heights' => [],
        ...$overrides,
    ];
}

it('should publish a release', function () {
    $this->freezeSecond();
    fakeGitHubRelease('3.6.2', body: '## Changes');

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.releases.store'), releasePayload(['type' => ReleaseType::NetworkUpgrade->value]))
        ->assertRedirect(route('admin.releases'))
        ->assertSessionHasNoErrors();

    $release = Release::sole();

    expect($release)
        ->version->toBe('3.6.2')
        ->title->toBe('Core release v3.6.2')
        ->github_url->toBe('https://github.com/ArkEcosystem/core/releases/tag/3.6.2')
        ->type->toBe(ReleaseType::NetworkUpgrade)
        ->notes->toBe('Please update before the weekend.')
        ->notify_delegates->toBeTrue()
        ->changelog->toBe('## Changes')
        ->published_at->toEqual(now());
});

it('should email delegates about a published release when asked', function (bool $notify, int $expected) {
    Queue::fake();
    fakeGitHubRelease('3.6.2');

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.releases.store'), releasePayload(['notify_delegates' => $notify]))
        ->assertSessionHasNoErrors();

    Queue::assertCount($expected);
})->with([
    'notify' => [true, 1],
    'do not notify' => [false, 0],
]);

it('should forbid users without admin access from publishing releases', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('admin.releases.store'), releasePayload())
        ->assertForbidden();

    expect(Release::count())->toBe(0);
});

it('should reject invalid release details', function (array $overrides, string $field) {
    Http::preventStrayRequests();

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.releases.store'), releasePayload($overrides))
        ->assertSessionHasErrors($field);

    expect(Release::count())->toBe(0);
})->with([
    'missing github url' => [['github_url' => ''], 'github_url'],
    'non github url' => [['github_url' => 'https://example.com/releases/tag/3.6.2'], 'github_url'],
    'github url that is not a release' => [['github_url' => 'https://github.com/ArkEcosystem/core'], 'github_url'],
    'missing version' => [['version' => ''], 'version'],
    'malformed version' => [['version' => 'v3.6'], 'version'],
    'missing title' => [['title' => ''], 'title'],
    'unknown type' => [['type' => 'hotfix'], 'type'],
    'missing notes' => [['notes' => ''], 'notes'],
]);

it('should reject a version that was already released', function () {
    Release::factory()->create(['version' => '3.6.2']);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.releases.store'), releasePayload())
        ->assertSessionHasErrors('version');

    expect(Release::count())->toBe(1);
});

it('should reject a release that cannot be found on GitHub', function () {
    Http::preventStrayRequests();
    Http::fake(['api.github.com/*' => Http::response(['message' => 'Not Found'], 404)]);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.releases.store'), releasePayload())
        ->assertSessionHasErrors('github_url');

    expect(Release::count())->toBe(0);
});

it('should reject a version that does not match the GitHub release', function () {
    fakeGitHubRelease('3.6.1');

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.releases.store'), releasePayload())
        ->assertSessionHasErrors(['version' => 'Version does not match the GitHub release (3.6.1)']);

    expect(Release::count())->toBe(0);
});

it('should offer upcoming milestones that no release has claimed', function () {
    Milestone::factory()->create(['height' => 29_000_000]);
    Milestone::factory()->create(['height' => 30_000_800]);
    Milestone::factory()->create(['height' => 31_000_000]);
    Release::factory()->create()->milestones()->attach(31_000_000);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.releases'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('availableMilestones', 1)
            ->where('availableMilestones.0.height', 30_000_800)
            ->where('availableMilestones.0.activatesAt', '2027-01-15T09:46:40+00:00'),
        );
});

it('should not offer milestones removed from the milestones file', function () {
    Milestone::factory()->removed()->create(['height' => 30_000_800]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.releases'))
        ->assertInertia(fn (Assert $page) => $page->where('availableMilestones', []));
});

it('should flag the milestones of a release removed from the milestones file', function () {
    $release = Release::factory()->published()->create();
    Milestone::factory()->create(['height' => 30_000_800]);
    Milestone::factory()->removed()->create(['height' => 30_002_000]);
    $release->milestones()->attach([30_000_800, 30_002_000]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.releases'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('releases.data.0.milestone_heights', [30_000_800, 30_002_000])
            ->where('releases.data.0.removed_milestone_heights', [30_002_000]),
        );
});

it('should offer no milestones when the network cannot be reached', function () {
    Http::swap(new Factory);
    Http::fake(['api.ark.io/*' => Http::response(status: 500)]);
    Milestone::factory()->create(['height' => 30_000_800]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.releases'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('availableMilestones', []));
});

it('should link the chosen milestones to the release', function () {
    Milestone::factory()->create(['height' => 30_000_800]);
    Milestone::factory()->create(['height' => 31_000_000]);
    fakeGitHubRelease('3.6.2');

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.releases.store'), releasePayload(['milestone_heights' => [31_000_000, 30_000_800]]))
        ->assertSessionHasNoErrors();

    expect(Release::sole()->milestones()->orderBy('height')->pluck('height')->all())->toBe([30_000_800, 31_000_000]);
});

it('should publish a release without milestones', function () {
    fakeGitHubRelease('3.6.2');

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.releases.store'), releasePayload())
        ->assertSessionHasNoErrors();

    expect(Release::sole()->milestones()->exists())->toBeFalse();
});

it('should reject a milestone that is not available', function (Closure $setUp) {
    $setUp();
    fakeGitHubRelease('3.6.2');

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.releases.store'), releasePayload(['milestone_heights' => [29_000_000]]))
        ->assertSessionHasErrors(['milestone_heights.0' => 'This milestone is no longer available']);

    expect(Release::query()->where('version', '3.6.2')->exists())->toBeFalse();
})->with([
    'unknown milestone' => [fn () => null],
    'already activated' => [fn () => Milestone::factory()->create(['height' => 29_000_000])],
    'linked to another release' => [function () {
        Milestone::factory()->create(['height' => 29_000_000]);
        Release::factory()->create()->milestones()->attach(29_000_000);
    }],
]);

it('should ask to retry when milestones cannot be checked', function () {
    Http::swap(new Factory);
    Http::fake(['api.ark.io/*' => Http::response(status: 500)]);
    Milestone::factory()->create(['height' => 30_000_800]);
    fakeGitHubRelease('3.6.2');

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.releases.store'), releasePayload(['milestone_heights' => [30_000_800]]))
        ->assertSessionHasErrors(['milestones' => "Couldn't reach the network to check milestones."])
        ->assertSessionDoesntHaveErrors('milestone_heights.0');

    expect(Release::query()->where('version', '3.6.2')->exists())->toBeFalse();
});

it('should reject the same milestone twice', function () {
    Milestone::factory()->create(['height' => 30_000_800]);
    fakeGitHubRelease('3.6.2');

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.releases.store'), releasePayload(['milestone_heights' => [30_000_800, 30_000_800]]))
        ->assertSessionHasErrors('milestone_heights.1');
});

it('should update a published release without publishing it again', function () {
    fakeGitHubRelease('3.6.2', body: '## Updated');
    Milestone::factory()->create(['height' => 30_000_800]);
    $publishedAt = now()->subDay()->startOfSecond();
    $release = Release::factory()->published()->create(['version' => '3.6.2', 'published_at' => $publishedAt]);
    $release->milestones()->attach(30_000_800);

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('admin.releases.update', $release), releasePayload([
            'title' => 'Renamed release',
            'milestone_heights' => [30_000_800],
        ]))
        ->assertRedirect(route('admin.releases'))
        ->assertSessionHasNoErrors();

    expect($release->refresh())
        ->title->toBe('Renamed release')
        ->changelog->toBe('## Updated')
        ->published_at->toEqual($publishedAt)
        ->and($release->milestones()->pluck('height')->all())->toBe([30_000_800]);
});

it('should email delegates about an updated release only when asked', function (?bool $notifyUpdate, bool $isQueued) {
    Queue::fake();
    fakeGitHubRelease('3.6.2');
    $release = Release::factory()->published()->create(['version' => '3.6.2']);

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('admin.releases.update', $release), releasePayload(array_filter(['notify_update' => $notifyUpdate], fn (?bool $value): bool => $value !== null)))
        ->assertSessionHasNoErrors();

    expect(Queue::pushed(NotifyDelegatesOfRelease::class))->toHaveCount((int) $isQueued);
})->with([
    'asked' => [true, true],
    'declined' => [false, false],
    'not asked' => [null, false],
]);

it('should keep a milestone the chain has passed when updating a published release', function () {
    fakeGitHubRelease('3.6.2');
    Milestone::factory()->create(['height' => 29_000_000]);
    $release = Release::factory()->published()->create(['version' => '3.6.2']);
    $release->milestones()->attach(29_000_000);

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('admin.releases.update', $release), releasePayload(['milestone_heights' => [29_000_000]]))
        ->assertSessionHasNoErrors();

    expect($release->milestones()->pluck('height')->all())->toBe([29_000_000]);
});

it('should not update a draft as a published release', function () {
    fakeGitHubRelease('3.6.2');
    $release = Release::factory()->create(['version' => '3.6.2']);

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('admin.releases.update', $release), releasePayload())
        ->assertConflict();

    expect($release->refresh()->published_at)->toBeNull();
});

it('should forbid users without admin access from updating releases', function () {
    $release = Release::factory()->published()->create(['version' => '3.6.2', 'title' => 'Original']);

    $this->actingAs(User::factory()->create())
        ->put(route('admin.releases.update', $release), releasePayload(['title' => 'Changed']))
        ->assertForbidden();

    expect($release->refresh()->title)->toBe('Original');
});

it('should list drafts first, then the most recently published releases', function () {
    $older = Release::factory()->published()->create(['published_at' => now()->subWeek()]);
    $newer = Release::factory()->published()->create(['published_at' => now()->subDay()]);
    $draft = Release::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.releases'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('releases.data.0.id', $draft->id)
            ->where('releases.data.0.status', 'draft')
            ->where('releases.data.1.id', $newer->id)
            ->where('releases.data.2.id', $older->id)
            ->where('statusCounts', ['all' => 3, 'published' => 2, 'draft' => 1]),
        );
});

it('should describe a release by its earliest milestone and its confirmations', function () {
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 3);
    $release = Release::factory()->published()->create([
        'type' => ReleaseType::NetworkUpgrade,
        'notes' => "\n**Upgrade** before the milestone.\nSecond line.",
    ]);
    Milestone::factory()->create(['height' => 30_002_000]);
    Milestone::factory()->create(['height' => 30_000_800]);
    $release->milestones()->attach([30_002_000, 30_000_800]);
    $active = Delegate::factory()->create(['rank' => 1]);
    $standby = Delegate::factory()->create(['rank' => 10]);
    $active->upgrades()->create(['release_id' => $release->id]);
    $standby->upgrades()->create(['release_id' => $release->id]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.releases'))
        ->assertInertia(fn (Assert $page) => $page->where('releases.data.0', [
            'id' => $release->id,
            'version' => $release->version,
            'title' => $release->title,
            'type' => 'network_upgrade',
            'status' => 'published',
            'summary' => 'Upgrade before the milestone.',
            'github_url' => $release->github_url,
            'notes' => $release->notes,
            'notify_delegates' => true,
            'milestone_heights' => [30_000_800, 30_002_000],
            'removed_milestone_heights' => [],
            'milestones' => [
                ['height' => 30_000_800, 'activatesAt' => CarbonImmutable::createFromTimestampUTC(1_800_006_400)->toIso8601String()],
                ['height' => 30_002_000, 'activatesAt' => CarbonImmutable::createFromTimestampUTC(1_800_016_000)->toIso8601String()],
            ],
            'published_at' => $release->published_at?->toIso8601String(),
            'activation_height' => 30_000_800,
            'activates_at' => CarbonImmutable::createFromTimestampUTC(1_800_006_400)->toIso8601String(),
            'confirmed' => 1,
            'active_count' => 3,
            'required_confirmations' => 2,
        ]));
});

it('should list a draft saved with only a version', function () {
    Release::factory()->create(['title' => null, 'github_url' => null, 'notes' => null, 'changelog' => null]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.releases'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('releases.data.0.title', null)
            ->where('releases.data.0.summary', '')
            ->where('releases.data.0.status', 'draft'));
});

it('should decode special characters in the summary', function () {
    Release::factory()->published()->create(['notes' => 'Fixes `a < b` & "quoted" names']);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.releases'))
        ->assertInertia(fn (Assert $page) => $page->where('releases.data.0.summary', 'Fixes a < b & "quoted" names'));
});

it('should not require confirmations before the active set is known', function () {
    Release::factory()->published()->create(['type' => ReleaseType::NetworkUpgrade]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.releases'))
        ->assertInertia(fn (Assert $page) => $page->where('releases.data.0.required_confirmations', 0));
});

it('should give a regular release the same confirmation threshold', function () {
    Release::factory()->published()->create(['type' => ReleaseType::Regular]);
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 3);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.releases'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('releases.data.0.required_confirmations', 2)
            ->where('releases.data.0.activation_height', null)
            ->where('releases.data.0.activates_at', null),
        );
});

it('should list the releases with the chosen status', function () {
    Release::factory()->published()->create();
    $draft = Release::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.releases', ['status' => 'draft']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('status', 'draft')
            ->has('releases.data', 1)
            ->where('releases.data.0.id', $draft->id),
        );
});

it('should list the releases matching any of the quick filters', function () {
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 1);
    $delegate = Delegate::factory()->create(['rank' => 1]);
    $upgrade = Release::factory()->published()->create(['type' => ReleaseType::NetworkUpgrade]);
    $confirmed = Release::factory()->published()->create(['type' => ReleaseType::Regular]);
    Release::factory()->published()->create(['type' => ReleaseType::Regular]);
    $delegate->upgrades()->create(['release_id' => $confirmed->id]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.releases', ['filters' => ['network_upgrade', 'all_confirmed', 'unknown']]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters', ['network_upgrade', 'all_confirmed'])
            ->has('releases.data', 2)
            ->where('releases.data.0.id', $confirmed->id)
            ->where('releases.data.1.id', $upgrade->id),
        );
});

it('should not treat a release as all confirmed while active delegates are missing', function () {
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 2);
    $release = Release::factory()->published()->create();
    Delegate::factory()->create(['rank' => 1])->upgrades()->create(['release_id' => $release->id]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.releases', ['filters' => ['all_confirmed']]))
        ->assertInertia(fn (Assert $page) => $page->has('releases.data', 0));
});

it('should list regular releases', function () {
    Release::factory()->published()->create(['type' => ReleaseType::NetworkUpgrade]);
    $regular = Release::factory()->published()->create(['type' => ReleaseType::Regular]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.releases', ['filters' => ['regular']]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('releases.data', 1)
            ->where('releases.data.0.id', $regular->id),
        );
});

it('should not treat any release as confirmed before the active set is known', function () {
    Release::factory()->published()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.releases', ['filters' => ['all_confirmed']]))
        ->assertInertia(fn (Assert $page) => $page->has('releases.data', 0));
});

it('should search releases by version or title', function (string $search) {
    $match = Release::factory()->published()->create(['version' => '3.7.0', 'title' => 'Block serialisation v3']);
    Release::factory()->published()->create(['version' => '3.6.1', 'title' => 'Performance improvements']);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.releases', ['search' => $search]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('search', $search)
            ->has('releases.data', 1)
            ->where('releases.data.0.id', $match->id),
        );
})->with(['version' => '3.7', 'title' => 'SERIALISATION']);

it('should ignore an unknown status', function () {
    Release::factory()->published()->create();
    Release::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.releases', ['status' => 'archived']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('status', null)
            ->has('releases.data', 2),
        );
});

it('should page releases by a supported page size', function (int $perPage, int $expected) {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.releases', ['per_page' => $perPage]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('releases.meta.per_page', $expected)
            ->where('perPageOptions', [10, 25, 50]),
        );
})->with([
    'supported' => [25, 25],
    'unsupported' => [7, 10],
]);
