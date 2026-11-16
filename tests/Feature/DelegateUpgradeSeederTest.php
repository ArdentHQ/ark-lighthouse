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
    $activeTotal = Delegate::query()->active()->count();
    $confirmed = 41;

    // The seeder confirms a fixed number of delegates, so the majority and the
    // remainder follow the active set of whichever network the suite runs on.
    expect(ActiveSetConfirmations::current($release)->jsonSerialize())->toMatchArray([
        'activeTotal' => $activeTotal,
        'confirmed' => $confirmed,
        'aboveMajority' => max(0, $confirmed - ActiveSetConfirmations::majorityThreshold($activeTotal)),
        'notConfirmed' => max(0, $activeTotal - $confirmed),
        'unclaimed' => 6,
    ])
        ->and(Delegate::query()->unclaimed()->upgradedTo($release)->exists())->toBeFalse();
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

it('should spread the seeded upgrades over the time since the release was published', function () {
    $this->seed([DelegateSeeder::class, ReleaseSeeder::class, DelegateUpgradeSeeder::class]);

    $release = Release::latestPublished();
    $confirmedAt = DelegateUpgrade::query()->pluck('created_at');

    expect($release->published_at->lte(now()->subDays(10)))->toBeTrue()
        ->and($confirmedAt->min()->gt($release->published_at))->toBeTrue()
        ->and($confirmedAt->max()->lte(now()))->toBeTrue()
        ->and($confirmedAt->map->toDateString()->unique()->count())->toBeGreaterThan(5);
});
