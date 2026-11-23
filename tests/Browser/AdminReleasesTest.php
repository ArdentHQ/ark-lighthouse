<?php

declare(strict_types=1);

use App\Jobs\NotifyDelegatesOfRelease;
use App\Models\Release;
use Illuminate\Support\Facades\Queue;

const PUBLISHABLE_RELEASE_VERSION = '3.7.0';

const PUBLISHABLE_RELEASE_URL = 'https://github.com/ArkEcosystem/core/releases/tag/'.PUBLISHABLE_RELEASE_VERSION;

/**
 * An admin DeveloperSeeder creates.
 */
const RELEASE_ADMIN_EMAIL = 'rok@ardenthq.com';

/**
 * The user DelegateSeeder claims the active set for.
 */
const RELEASE_DELEGATE_EMAIL = 'user@example.com';

beforeEach(function (): void {
    fakeGitHubRelease(PUBLISHABLE_RELEASE_VERSION, body: '- Faster block sync');
    fakeBlockRate();
    Queue::fake([NotifyDelegatesOfRelease::class]);
});

/**
 * A draft of the release the GitHub fake serves, ready to publish.
 */
function publishableDraftRelease(): Release
{
    return Release::factory()->create([
        'version' => PUBLISHABLE_RELEASE_VERSION,
        'title' => 'Core release v'.PUBLISHABLE_RELEASE_VERSION,
        'github_url' => PUBLISHABLE_RELEASE_URL,
        'notes' => 'Upgrade before the next round.',
    ]);
}

it('saves a new release as a draft', function (int $width): void {
    signInAs($width, RELEASE_ADMIN_EMAIL)
        ->navigate(route('admin.releases'))
        ->click('New Release')
        ->fill('input[placeholder^="https://github.com"]', PUBLISHABLE_RELEASE_URL)
        ->assertValue('input[placeholder="Enter version"]', PUBLISHABLE_RELEASE_VERSION)
        ->fill('input[placeholder$="release v X.Y.Z"]', 'Core release v'.PUBLISHABLE_RELEASE_VERSION)
        ->fill('textarea[placeholder^="Write a message"]', 'Upgrade before the next round.')
        ->click('button[aria-label="Save as draft"]')
        ->assertSee('Draft saved')
        ->assertSee('Core release v'.PUBLISHABLE_RELEASE_VERSION)
        ->assertNoJavaScriptErrors();

    expect(Release::query()->where('version', PUBLISHABLE_RELEASE_VERSION)->sole())
        ->title->toBe('Core release v'.PUBLISHABLE_RELEASE_VERSION)
        ->published_at->toBeNull();
})->with('widths');

it('previews a draft before it is published', function (int $width): void {
    publishableDraftRelease();

    signInAs($width, RELEASE_ADMIN_EMAIL)
        ->navigate(route('admin.releases'))
        ->click('Actions for release '.PUBLISHABLE_RELEASE_VERSION)
        ->click('Edit release')
        ->assertSee('Status: Draft')
        ->click('Preview')
        ->assertSee('Upgrade before the next round.')
        ->assertSee('Faster block sync')
        ->assertNoJavaScriptErrors();
})->with('widths');

it('publishes a draft to the delegate dashboard', function (int $width): void {
    $release = publishableDraftRelease();

    signInAs($width, RELEASE_ADMIN_EMAIL)
        ->navigate(route('admin.releases'))
        ->click('Actions for release '.PUBLISHABLE_RELEASE_VERSION)
        ->click('Edit release')
        ->click('Publish & send')
        ->assertSee('Release published')
        ->assertNoJavaScriptErrors()
        ->navigate(route('home'))
        ->click('[aria-label="Log out"]');

    expect($release->refresh()->published_at)->not->toBeNull();
    Queue::assertPushed(NotifyDelegatesOfRelease::class);

    signInAs($width, RELEASE_DELEGATE_EMAIL)
        ->assertSee('Core release v'.PUBLISHABLE_RELEASE_VERSION)
        ->assertSee('Upgrade before the next round.')
        ->assertNoJavaScriptErrors();
})->with('widths');

it('moves an unpublished release back to the drafts', function (int $width): void {
    $release = Release::query()->published()->sole();

    signInAs($width, RELEASE_ADMIN_EMAIL)
        ->navigate(route('admin.releases'))
        ->click("Actions for release {$release->version}")
        ->click('Unpublish')
        ->click('Unpublish release')
        ->assertSee('Release unpublished')
        ->assertNoJavaScriptErrors();

    expect($release->refresh()->published_at)->toBeNull();
})->with('widths');
