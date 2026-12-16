<?php

declare(strict_types=1);

use App\Data\ObservedVersions;
use App\Models\Delegate;
use App\Models\Release;
use Database\Seeders\DelegateObservationSeeder;
use Database\Seeders\DelegateSeeder;
use Database\Seeders\DelegateUpgradeSeeder;
use Database\Seeders\ReleaseSeeder;

it('should seed observed versions covering every observed count', function () {
    $this->freezeTime();
    $this->seed([DelegateSeeder::class, ReleaseSeeder::class, DelegateUpgradeSeeder::class, DelegateObservationSeeder::class]);

    $observed = ObservedVersions::current(Release::latestPublished())->jsonSerialize();

    expect($observed)->toBe([
        'version' => '3.6.2',
        'observed' => 33,
        'confirmedNotObserved' => 8,
        'observedNotConfirmed' => 2,
        'observedOutdated' => 2,
        'versionUnavailable' => 6,
        'observedAt' => now()->subHour()->toIso8601String(),
    ]);
    expect(array_sum(array_slice($observed, 1, 5)))->toBe(Delegate::query()->active()->count());
});

it('should give every observed delegate an ip', function () {
    $this->seed([DelegateSeeder::class, ReleaseSeeder::class, DelegateUpgradeSeeder::class, DelegateObservationSeeder::class]);

    expect(Delegate::query()->whereNotNull('observed_version')->whereNull('observed_ip')->exists())->toBeFalse();
});

it('should not seed observed versions without a published release', function () {
    $this->seed([DelegateSeeder::class, DelegateObservationSeeder::class]);

    expect(Delegate::query()->whereNotNull('observed_version')->exists())->toBeFalse();
});

it('should not seed observed versions once one is observed', function () {
    $this->seed([DelegateSeeder::class, ReleaseSeeder::class, DelegateUpgradeSeeder::class]);
    Delegate::query()->active()->first()->forceFill(['observed_version' => '3.6.2'])->save();

    $this->seed(DelegateObservationSeeder::class);

    expect(Delegate::query()->whereNotNull('observed_version')->count())->toBe(1);
});
