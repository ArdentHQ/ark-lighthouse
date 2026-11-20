<?php

declare(strict_types=1);

use App\Data\ReleaseUpdateStatus;
use App\Models\Delegate;
use App\Models\Release;
use App\Models\User;

it('should list the user\'s delegates with whether each confirmed the release', function () {
    $user = User::factory()->create();
    $release = Release::factory()->published()->create();
    $other = Release::factory()->published()->create();
    $updated = Delegate::factory()->claimed($user)->create(['rank' => 2]);
    $updated->upgrades()->create(['release_id' => $release->id]);
    $outdated = Delegate::factory()->claimed($user)->create(['rank' => 1]);
    $outdated->upgrades()->create(['release_id' => $other->id]);
    Delegate::factory()->claimed()->create()->upgrades()->create(['release_id' => $release->id]);

    expect(ReleaseUpdateStatus::forUser($user, $release)->jsonSerialize()['delegates'])->toBe([
        ['username' => $outdated->username, 'address' => $outdated->address, 'rank' => 1, 'isUpdated' => false],
        ['username' => $updated->username, 'address' => $updated->address, 'rank' => 2, 'isUpdated' => true],
    ]);
});
