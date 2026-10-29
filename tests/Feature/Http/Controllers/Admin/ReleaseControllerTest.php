<?php

declare(strict_types=1);

use App\Enums\ReleaseType;
use App\Models\Delegate;
use App\Models\Milestone;
use App\Models\Release;
use App\Models\User;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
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
