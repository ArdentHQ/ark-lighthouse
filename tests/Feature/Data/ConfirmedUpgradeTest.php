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

it('should list only the user\'s delegates that confirmed the latest release', function () {
    $user = User::factory()->create();
    $latest = Release::factory()->published()->create(['published_at' => now()]);
    $previous = Release::factory()->published()->create(['published_at' => now()->subDay()]);
    $updated = Delegate::factory()->claimed($user)->create(['rank' => 2]);
    $updated->upgrades()->create(['release_id' => $latest->id]);
    Delegate::factory()->claimed($user)->create(['rank' => 1])->upgrades()->create(['release_id' => $previous->id]);
    Delegate::factory()->claimed()->create()->upgrades()->create(['release_id' => $latest->id]);

    expect(ConfirmedUpgrade::forUser($user)?->jsonSerialize()['delegates'])->toBe([
        ['username' => $updated->username, 'address' => $updated->address, 'rank' => 2, 'isUpdated' => true],
    ]);
});
