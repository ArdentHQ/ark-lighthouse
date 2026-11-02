<?php

declare(strict_types=1);

use App\Models\Milestone;
use App\Models\Release;
use App\Models\User;
use Illuminate\Support\Facades\Http;

beforeEach(fn () => fakeBlockRate(height: 30_000_000));

it('should publish a draft', function () {
    $this->freezeSecond();
    fakeGitHubRelease('3.7.0', body: '## Changes');
    $release = Release::factory()->create([
        'version' => '3.7.0',
        'github_url' => 'https://github.com/ArkEcosystem/core/releases/tag/3.7.0',
        'changelog' => null,
    ]);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.releases.publish', $release))
        ->assertRedirect(route('admin.releases'))
        ->assertSessionHasNoErrors();

    expect($release->refresh())
        ->changelog->toBe('## Changes')
        ->published_at->toEqual(now());
});

it('should publish a draft with the milestones linked to it', function () {
    fakeGitHubRelease('3.7.0');
    Milestone::factory()->create(['height' => 30_000_800]);
    $release = Release::factory()->create([
        'version' => '3.7.0',
        'github_url' => 'https://github.com/ArkEcosystem/core/releases/tag/3.7.0',
    ]);
    $release->milestones()->attach(30_000_800);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.releases.publish', $release))
        ->assertSessionHasNoErrors();

    expect($release->refresh()->published_at)->not->toBeNull();
});

it('should ask to complete an incomplete draft before publishing', function () {
    $release = Release::factory()->create(['title' => null, 'github_url' => null, 'notes' => null]);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.releases.publish', $release))
        ->assertSessionHasErrors(['github_url' => 'Complete the release details before publishing']);

    expect($release->refresh()->published_at)->toBeNull();
});

it('should not publish a draft whose milestone the chain has passed', function () {
    fakeGitHubRelease('3.7.0');
    Milestone::factory()->create(['height' => 29_000_000]);
    $release = Release::factory()->create([
        'version' => '3.7.0',
        'github_url' => 'https://github.com/ArkEcosystem/core/releases/tag/3.7.0',
    ]);
    $release->milestones()->attach(29_000_000);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.releases.publish', $release))
        ->assertSessionHasErrors(['milestone_heights.0' => 'This milestone is no longer available']);
});

it('should not publish a release twice', function () {
    fakeGitHubRelease('3.7.0');
    $release = Release::factory()->published()->create([
        'version' => '3.7.0',
        'github_url' => 'https://github.com/ArkEcosystem/core/releases/tag/3.7.0',
    ]);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.releases.publish', $release))
        ->assertSessionHasErrors(['release' => 'This release is already published']);
});

it('should not publish a release that another request published first', function () {
    $release = Release::factory()->create([
        'version' => '3.7.0',
        'github_url' => 'https://github.com/ArkEcosystem/core/releases/tag/3.7.0',
    ]);
    $publishedAt = now()->subMinute()->startOfSecond();
    Http::fake([
        'api.github.com/repos/*/releases/tags/*' => function () use ($release, $publishedAt) {
            Release::query()->whereKey($release->id)->update(['published_at' => $publishedAt]);

            return Http::response(['tag_name' => '3.7.0', 'name' => 'Core 3.7.0', 'body' => '']);
        },
    ]);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.releases.publish', $release))
        ->assertRedirect(route('admin.releases'));

    expect($release->refresh()->published_at)->toEqual($publishedAt);
});

it('should forbid users without admin access from publishing drafts', function () {
    $release = Release::factory()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('admin.releases.publish', $release))
        ->assertForbidden();

    expect($release->refresh()->published_at)->toBeNull();
});
