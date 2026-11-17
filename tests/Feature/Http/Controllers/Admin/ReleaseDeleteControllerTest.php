<?php

declare(strict_types=1);

use App\Models\Delegate;
use App\Models\Release;
use App\Models\User;

it('should delete a draft release', function () {
    $release = Release::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->delete(route('admin.releases.destroy', $release))
        ->assertRedirect(route('admin.releases'));

    expect(Release::find($release->id))->toBeNull();
});

it('should delete a published release', function () {
    $release = Release::factory()->published()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->delete(route('admin.releases.destroy', $release))
        ->assertRedirect(route('admin.releases'));

    expect(Release::find($release->id))->toBeNull();
});

it('should delete upgrade confirmations when a release is deleted', function () {
    $release = Release::factory()->published()->create();
    Delegate::factory()->create()->upgrades()->create(['release_id' => $release->id]);

    $this->actingAs(User::factory()->admin()->create())
        ->delete(route('admin.releases.destroy', $release));

    expect(Release::find($release->id))->toBeNull();
});

it('should forbid users without admin access from deleting releases', function () {
    $release = Release::factory()->create();

    $this->actingAs(User::factory()->create())
        ->delete(route('admin.releases.destroy', $release))
        ->assertForbidden();

    expect(Release::find($release->id))->not->toBeNull();
});
