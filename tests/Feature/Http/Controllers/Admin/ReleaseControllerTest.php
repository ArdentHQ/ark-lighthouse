<?php

declare(strict_types=1);

use App\Enums\ReleaseStatus;
use App\Enums\ReleaseType;
use App\Models\Delegate;
use App\Models\Release;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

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

it('should count verified delegates who would be emailed about a release', function () {
    User::factory()->count(2)->create();
    User::factory()->unverified()->create();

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
        ...$overrides,
    ];
}

it('should publish a release', function () {
    $this->freezeSecond();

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
        ->status->toBe(ReleaseStatus::Published)
        ->published_at->toEqual(now());
});

it('should forbid users without admin access from publishing releases', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('admin.releases.store'), releasePayload())
        ->assertForbidden();

    expect(Release::count())->toBe(0);
});

it('should reject invalid release details', function (array $overrides, string $field) {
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
