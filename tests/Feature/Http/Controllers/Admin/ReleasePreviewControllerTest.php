<?php

declare(strict_types=1);

use App\Enums\ReleaseType;
use App\Models\Delegate;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Fixtures\TestDelegate;

beforeEach(fn () => fakeBlockRate(height: 30_000_000, forgedAt: 1_800_000_000, secondsPerBlock: 8.0));

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function previewPayload(array $overrides = []): array
{
    return [
        'github_url' => 'https://github.com/ArkEcosystem/core/releases/tag/3.6.2',
        'version' => '3.6.2',
        'title' => 'Block serialisation v3',
        'type' => ReleaseType::NetworkUpgrade->value,
        'notes' => 'Upgrade **before** the milestone.',
        'milestone_heights' => [],
        ...$overrides,
    ];
}

it('should forbid users without admin access', function () {
    $this->actingAs(User::factory()->create())
        ->postJson(route('admin.releases.preview'), previewPayload())
        ->assertForbidden();
});

it('should render the notes and changelog as markdown without raw html', function () {
    fakeGitHubRelease('3.6.2', body: "- Faster sync\n\n<script>alert(1)</script>");

    $this->actingAs(User::factory()->admin()->create())
        ->postJson(route('admin.releases.preview'), previewPayload())
        ->assertOk()
        ->assertJsonPath('notes', "<p>Upgrade <strong>before</strong> the milestone.</p>\n")
        ->assertJsonPath('changelog', "<ul>\n<li>Faster sync</li>\n</ul>\n\n");
});

it('should estimate the activation of the earliest selected milestone', function () {
    fakeGitHubRelease('3.6.2');

    $this->actingAs(User::factory()->admin()->create())
        ->postJson(route('admin.releases.preview'), previewPayload(['milestone_heights' => [30_002_000, 30_000_800]]))
        ->assertOk()
        ->assertJsonPath('activation', [
            'height' => 30_000_800,
            'activatesAt' => CarbonImmutable::createFromTimestampUTC(1_800_006_400)->toIso8601String(),
        ]);
});

it('should leave out the activation when no milestone is selected', function () {
    fakeGitHubRelease('3.6.2');

    $this->actingAs(User::factory()->admin()->create())
        ->postJson(route('admin.releases.preview'), previewPayload())
        ->assertOk()
        ->assertJsonPath('activation', null)
        ->assertJsonPath('isActivationUnavailable', false);
});

it('should show the top active delegates as sample delegates', function () {
    fakeGitHubRelease('3.6.2');
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 51);
    $first = TestDelegate::Alpha;
    $second = TestDelegate::Bravo;
    $third = TestDelegate::Charlie;
    $fourth = TestDelegate::Delta;
    Delegate::factory()->create([...$third->attributes(), 'rank' => 3]);
    Delegate::factory()->create([...$first->attributes(), 'rank' => 1]);
    Delegate::factory()->create([...$second->attributes(), 'rank' => 2]);
    Delegate::factory()->create([...$fourth->attributes(), 'rank' => 4]);

    $response = $this->actingAs(User::factory()->admin()->create())
        ->postJson(route('admin.releases.preview'), previewPayload())
        ->assertOk()
        ->assertJsonPath('delegates', [
            ['username' => $first->username(), 'address' => $first->address(), 'rank' => 1, 'isUpdated' => false],
            ['username' => $second->username(), 'address' => $second->address(), 'rank' => 2, 'isUpdated' => false],
            ['username' => $third->username(), 'address' => $third->address(), 'rank' => 3, 'isUpdated' => false],
        ]);

    expect($response->json('email'))
        ->toContain($first->username(), $second->username(), $third->username())
        ->not->toContain($fourth->username());
});

it('should flag the activation as unavailable when the network cannot be reached', function () {
    Http::swap(new Factory);
    Http::fake([nodeUrl('*') => Http::response(status: 500)]);
    fakeGitHubRelease('3.6.2');

    $this->actingAs(User::factory()->admin()->create())
        ->postJson(route('admin.releases.preview'), previewPayload(['milestone_heights' => [30_000_800]]))
        ->assertOk()
        ->assertJsonPath('activation', null)
        ->assertJsonPath('isActivationUnavailable', true);
});

it('should render the release email', function () {
    fakeGitHubRelease('3.6.2');

    $email = $this->actingAs(User::factory()->admin()->create())
        ->postJson(route('admin.releases.preview'), previewPayload(['milestone_heights' => [30_000_800]]))
        ->assertOk()
        ->json('email');

    expect($email)->toContain(
        '3.6.2',
        'Block serialisation v3',
        'Network upgrade',
        '30,000,800',
        'https://github.com/ArkEcosystem/core/releases/tag/3.6.2',
        route('dashboard'),
    );
});

it('should reject a release that cannot be found on GitHub', function () {
    Http::fake(['api.github.com/*' => Http::response(['message' => 'Not Found'], 404)]);

    $this->actingAs(User::factory()->admin()->create())
        ->postJson(route('admin.releases.preview'), previewPayload())
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['github_url' => 'This release could not be found on GitHub']);
});

it('should reject a release from another repository without calling GitHub', function () {
    Http::preventStrayRequests();

    $this->actingAs(User::factory()->admin()->create())
        ->postJson(route('admin.releases.preview'), previewPayload(['github_url' => 'https://github.com/someone/core/releases/tag/3.6.2']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['github_url' => 'Enter a release from the ArkEcosystem/core repository']);
});

it('should not look up the release on GitHub when the details are invalid', function () {
    fakeGitHubRelease('3.6.2');

    $this->actingAs(User::factory()->admin()->create())
        ->postJson(route('admin.releases.preview'), previewPayload(['title' => '']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['title']);

    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'api.github.com'));
});

it('should reject milestone heights that are not integers', function () {
    fakeGitHubRelease('3.6.2');

    $this->actingAs(User::factory()->admin()->create())
        ->postJson(route('admin.releases.preview'), previewPayload(['milestone_heights' => ['30000800']]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['milestone_heights.0']);
});
