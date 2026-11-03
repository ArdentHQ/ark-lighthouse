<?php

declare(strict_types=1);

use App\Models\Delegate;
use App\Models\Release;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

it('should return a published release to draft', function () {
    $release = Release::factory()->published()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.releases.unpublish', $release))
        ->assertRedirect(route('admin.releases'));

    expect($release->refresh()->published_at)->toBeNull();
});

it('should not resume the emails still waiting when the release is published again', function () {
    Mail::fake();
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create();
    $release = Release::factory()->published()->create();
    $email = queueReleaseEmail($release, $user);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.releases.unpublish', $release));
    $release->refresh()->update(['published_at' => now()]);
    runQueuedEmail($email);

    Mail::assertNothingSent();
});

it('should keep the confirmations of an unpublished release', function () {
    $release = Release::factory()->published()->create();
    Delegate::factory()->create()->upgrades()->create(['release_id' => $release->id]);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.releases.unpublish', $release));

    expect($release->upgrades()->count())->toBe(1);
});

it('should not unpublish a draft', function () {
    $release = Release::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.releases.unpublish', $release))
        ->assertConflict();
});

it('should forbid users without admin access from unpublishing releases', function () {
    $release = Release::factory()->published()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('admin.releases.unpublish', $release))
        ->assertForbidden();

    expect($release->refresh()->published_at)->not->toBeNull();
});
