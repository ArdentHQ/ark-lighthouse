<?php

declare(strict_types=1);

use App\Data\ConfirmedUpgrade;
use App\Models\Delegate;
use App\Models\Release;
use App\Models\User;

it('should return nothing while none of the user\'s delegates confirmed the latest release', function () {
    $user = User::factory()->create();
    $latest = Release::factory()->published()->create(['published_at' => now()]);
    $previous = Release::factory()->published()->create(['published_at' => now()->subDay()]);
    Delegate::factory()->claimed($user)->create()->upgrades()->create(['release_id' => $previous->id]);

    expect($latest->is(Release::latestPublished()))->toBeTrue()
        ->and(ConfirmedUpgrade::forUser($user))->toBeNull();
});
