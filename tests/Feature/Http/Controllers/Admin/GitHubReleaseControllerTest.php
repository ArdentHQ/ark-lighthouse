<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

const RELEASE_URL = 'https://github.com/ArkEcosystem/core/releases/tag/v3.6.2';

it('should forbid users without admin access', function () {
    $this->actingAs(User::factory()->create())
        ->getJson(route('admin.releases.github-release', ['github_url' => RELEASE_URL]))
        ->assertForbidden();
});

it('should return the release version and name from GitHub', function () {
    fakeGitHubRelease('v3.6.2', name: 'Block serialisation v3');

    $this->actingAs(User::factory()->admin()->create())
        ->getJson(route('admin.releases.github-release', ['github_url' => RELEASE_URL]))
        ->assertOk()
        ->assertExactJson(['version' => '3.6.2', 'name' => 'Block serialisation v3']);

    Http::assertSent(fn ($request) => $request->url() === 'https://api.github.com/repos/ArkEcosystem/core/releases/tags/v3.6.2');
});

it('should reject a release that cannot be found on GitHub', function () {
    Http::preventStrayRequests();
    Http::fake(['api.github.com/*' => Http::response(['message' => 'Not Found'], 404)]);

    $this->actingAs(User::factory()->admin()->create())
        ->getJson(route('admin.releases.github-release', ['github_url' => RELEASE_URL]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['github_url' => 'This release could not be found on GitHub']);
});

it('should reject the lookup when GitHub cannot be reached', function () {
    Http::preventStrayRequests();
    Http::fake(['api.github.com/*' => fn () => throw new ConnectionException('timeout')]);

    $this->actingAs(User::factory()->admin()->create())
        ->getJson(route('admin.releases.github-release', ['github_url' => RELEASE_URL]))
        ->assertJsonValidationErrors('github_url');
});

it('should reject URLs that are not GitHub release pages without calling GitHub', function (string $url) {
    Http::preventStrayRequests();

    $this->actingAs(User::factory()->admin()->create())
        ->getJson(route('admin.releases.github-release', ['github_url' => $url]))
        ->assertJsonValidationErrors('github_url');
})->with([
    'other host' => ['https://example.com/ArkEcosystem/core/releases/tag/3.6.2'],
    'repository page' => ['https://github.com/ArkEcosystem/core'],
]);

it('should look a release up on GitHub once while it is cached', function () {
    fakeGitHubRelease('3.6.2');
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->getJson(route('admin.releases.github-release', ['github_url' => RELEASE_URL]))->assertOk();
    $this->actingAs($admin)->getJson(route('admin.releases.github-release', ['github_url' => RELEASE_URL]))->assertOk();

    Http::assertSentCount(1);
});

it('should reject releases from other repositories without calling GitHub', function (string $url) {
    Http::preventStrayRequests();

    $this->actingAs(User::factory()->admin()->create())
        ->getJson(route('admin.releases.github-release', ['github_url' => $url]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['github_url' => 'Enter a release from the ArkEcosystem/core repository']);
})->with([
    'other owner' => ['https://github.com/someone/core/releases/tag/3.6.2'],
    'other repository' => ['https://github.com/ArkEcosystem/mainsail/releases/tag/3.6.2'],
    'qa repository' => ['https://github.com/ArdentHQ/lighthouse-qa-releases/releases/tag/3.6.2'],
]);

it('should accept the repository case insensitively', function () {
    fakeGitHubRelease('3.6.2');

    $this->actingAs(User::factory()->admin()->create())
        ->getJson(route('admin.releases.github-release', ['github_url' => 'https://github.com/arkecosystem/Core/releases/tag/3.6.2']))
        ->assertOk();
});

it('should accept releases from the configured repository', function () {
    config(['services.ark.release_repository' => 'ArkEcosystem/mainsail']);
    fakeGitHubRelease('3.6.2');

    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->getJson(route('admin.releases.github-release', ['github_url' => 'https://github.com/ArkEcosystem/mainsail/releases/tag/3.6.2']))
        ->assertOk();

    $this->actingAs($admin)
        ->getJson(route('admin.releases.github-release', ['github_url' => RELEASE_URL]))
        ->assertJsonValidationErrors(['github_url' => 'Enter a release from the ArkEcosystem/mainsail repository']);
});

it('should accept releases from the configured qa repository', function () {
    config(['services.ark.qa_release_repository' => 'ArdentHQ/lighthouse-qa-releases']);
    fakeGitHubRelease('3.6.2');

    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->getJson(route('admin.releases.github-release', ['github_url' => 'https://github.com/ArdentHQ/lighthouse-qa-releases/releases/tag/3.6.2']))
        ->assertOk();

    $this->actingAs($admin)
        ->getJson(route('admin.releases.github-release', ['github_url' => 'https://github.com/someone/core/releases/tag/3.6.2']))
        ->assertJsonValidationErrors(['github_url' => 'Enter a release from the ArkEcosystem/core or ArdentHQ/lighthouse-qa-releases repository']);
});
