<?php

declare(strict_types=1);

use App\Enums\ReleaseType;
use App\Models\Delegate;
use App\Models\Milestone;
use App\Models\Release;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

beforeEach(fn () => fakeBlockRate(height: 30_000_000));

function publishPayload(array $overrides = []): array
{
    return [
        'github_url' => 'https://github.com/ArkEcosystem/core/releases/tag/3.7.0',
        'version' => '3.7.0',
        'title' => 'Core release v3.7.0',
        'type' => ReleaseType::Regular->value,
        'notes' => 'Please update before the weekend.',
        'notify_delegates' => true,
        'milestone_heights' => [],
        ...$overrides,
    ];
}

it('should publish a draft with the submitted details', function () {
    $this->freezeSecond();
    fakeGitHubRelease('3.7.0', body: '## Changes');
    $release = Release::factory()->create(['version' => '3.7.0', 'title' => null, 'changelog' => null]);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.releases.publish', $release), publishPayload())
        ->assertRedirect(route('admin.releases'))
        ->assertSessionHasNoErrors();

    expect($release->refresh())
        ->title->toBe('Core release v3.7.0')
        ->changelog->toBe('## Changes')
        ->published_at->toEqual(now());
});

it('should email delegates about a published draft when asked', function (bool $notify, int $expected) {
    Mail::fake();
    fakeGitHubRelease('3.7.0');
    Delegate::factory()->claimed()->create();
    $release = Release::factory()->create(['version' => '3.7.0']);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.releases.publish', $release), publishPayload(['notify_delegates' => $notify]))
        ->assertSessionHasNoErrors();

    Mail::assertQueuedCount($expected);
})->with([
    'notify' => [true, 1],
    'do not notify' => [false, 0],
]);

it('should keep the milestones linked to the draft available when publishing it', function () {
    fakeGitHubRelease('3.7.0');
    Milestone::factory()->create(['height' => 30_000_800]);
    Milestone::factory()->create(['height' => 30_002_000]);
    $release = Release::factory()->create(['version' => '3.7.0']);
    $release->milestones()->attach(30_000_800);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.releases.publish', $release), publishPayload(['milestone_heights' => [30_002_000, 30_000_800]]))
        ->assertSessionHasNoErrors();

    expect($release->milestones()->pluck('height')->sort()->values()->all())->toBe([30_000_800, 30_002_000]);
});

it('should not publish a draft with a milestone the chain has passed', function () {
    fakeGitHubRelease('3.7.0');
    Milestone::factory()->create(['height' => 29_000_000]);
    $release = Release::factory()->create(['version' => '3.7.0']);
    $release->milestones()->attach(29_000_000);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.releases.publish', $release), publishPayload(['milestone_heights' => [29_000_000]]))
        ->assertSessionHasErrors(['milestone_heights.0' => 'This milestone is no longer available']);

    expect($release->refresh()->published_at)->toBeNull();
});

it('should ask to complete the details before publishing', function () {
    $release = Release::factory()->create(['version' => '3.7.0']);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.releases.publish', $release), publishPayload(['title' => '']))
        ->assertSessionHasErrors(['title' => 'Complete the release details before publishing']);

    expect($release->refresh()->published_at)->toBeNull();
});

it('should not publish a release twice', function () {
    fakeGitHubRelease('3.7.0');
    $release = Release::factory()->published()->create(['version' => '3.7.0']);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.releases.publish', $release), publishPayload())
        ->assertSessionHasErrors(['release' => 'This release is already published']);
});

it('should not publish a release that another request published first', function () {
    Mail::fake();
    Delegate::factory()->claimed()->create();
    $release = Release::factory()->create(['version' => '3.7.0', 'title' => 'Original']);
    $publishedAt = now()->subMinute()->startOfSecond();
    Http::fake([
        'api.github.com/repos/*/releases/tags/*' => function () use ($release, $publishedAt) {
            Release::query()->whereKey($release->id)->update(['published_at' => $publishedAt]);

            return Http::response(['tag_name' => '3.7.0', 'name' => 'Core 3.7.0', 'body' => '']);
        },
    ]);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.releases.publish', $release), publishPayload())
        ->assertRedirect(route('admin.releases'));

    expect($release->refresh())
        ->published_at->toEqual($publishedAt)
        ->title->toBe('Original');

    Mail::assertNothingQueued();
});

it('should forbid users without admin access from publishing drafts', function () {
    $release = Release::factory()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('admin.releases.publish', $release), publishPayload())
        ->assertForbidden();

    expect($release->refresh()->published_at)->toBeNull();
});
