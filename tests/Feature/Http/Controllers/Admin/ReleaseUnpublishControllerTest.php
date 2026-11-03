<?php

declare(strict_types=1);

use App\Models\Delegate;
use App\Models\Release;
use App\Models\User;
use Illuminate\Support\Str;

it('should return a published release to draft', function () {
    $release = Release::factory()->published()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.releases.unpublish', $release))
        ->assertRedirect(route('admin.releases'));

    expect($release->refresh()->published_at)->toBeNull();
});

it('should stop the emails still waiting to be sent', function () {
    $release = Release::factory()->published()->create(['notification_send_id' => (string) Str::uuid()]);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.releases.unpublish', $release));

    expect($release->refresh()->notification_send_id)->toBeNull();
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
