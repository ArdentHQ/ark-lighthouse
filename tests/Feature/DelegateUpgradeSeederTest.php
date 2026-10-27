<?php

declare(strict_types=1);

use App\Data\ActiveSetConfirmations;
use App\Data\ObservedVersions;
use App\Models\Delegate;
use App\Models\DelegateUpgrade;
use App\Models\Release;
use Database\Seeders\DelegateSeeder;
use Database\Seeders\DelegateUpgradeSeeder;
use Database\Seeders\ReleaseSeeder;

it('should seed upgrades and observed versions for the latest release', function () {
    $this->seed([DelegateSeeder::class, ReleaseSeeder::class, DelegateUpgradeSeeder::class]);

    $release = Release::latestPublished();

    expect(ActiveSetConfirmations::current($release)->jsonSerialize())->toMatchArray([
        'activeTotal' => 51,
        'confirmed' => 41,
        'aboveMajority' => 15,
        'notConfirmed' => 10,
        'unclaimed' => 6,
    ])
        ->and(ObservedVersions::current($release)->jsonSerialize())->toBe([
            'version' => '3.6.2',
            'observed' => 34,
            'confirmedNotObserved' => 9,
            'observedNotConfirmed' => 2,
            'versionUnavailable' => 6,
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

    expect(DelegateUpgrade::query()->count())->toBe(1)
        ->and(Delegate::query()->whereNotNull('observed_version')->exists())->toBeFalse();
});

it('should spread the seeded upgrades over the time since the release was published', function () {
    $this->seed([DelegateSeeder::class, ReleaseSeeder::class, DelegateUpgradeSeeder::class]);

    $release = Release::latestPublished();
    $confirmedAt = DelegateUpgrade::query()->pluck('created_at');

    expect($release->published_at->lte(now()->subDays(10)))->toBeTrue()
        ->and($confirmedAt->min()->gt($release->published_at))->toBeTrue()
        ->and($confirmedAt->max()->lte(now()))->toBeTrue()
        ->and($confirmedAt->map->toDateString()->unique()->count())->toBeGreaterThan(5);
});
