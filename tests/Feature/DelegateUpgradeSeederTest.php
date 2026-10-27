<?php

declare(strict_types=1);

use App\Data\ActiveSetConfirmations;
use App\Models\Delegate;
use App\Models\DelegateUpgrade;
use App\Models\Release;
use Database\Seeders\DelegateSeeder;
use Database\Seeders\DelegateUpgradeSeeder;
use Database\Seeders\ReleaseSeeder;

it('should seed upgrades for the latest release', function () {
    $this->seed([DelegateSeeder::class, ReleaseSeeder::class, DelegateUpgradeSeeder::class]);

    $release = Release::latestPublished();

    expect(ActiveSetConfirmations::current($release)->jsonSerialize())->toMatchArray([
        'activeTotal' => 51,
        'confirmed' => 41,
        'aboveMajority' => 15,
        'notConfirmed' => 10,
        'unclaimed' => 6,
    ])
        ->and(Delegate::query()->whereNull('user_id')->upgradedTo($release)->exists())->toBeFalse();
});

it('should not seed upgrades without a published release', function () {
    $this->seed([DelegateSeeder::class, DelegateUpgradeSeeder::class]);

    expect(DelegateUpgrade::query()->exists())->toBeFalse();
});

it('should not seed upgrades once one is confirmed', function () {
    $this->seed([DelegateSeeder::class, ReleaseSeeder::class]);
    Delegate::query()->active()->first()->upgrades()->create(['release_id' => Release::latestPublished()->id]);

    $this->seed(DelegateUpgradeSeeder::class);

    expect(DelegateUpgrade::query()->count())->toBe(1);
});
