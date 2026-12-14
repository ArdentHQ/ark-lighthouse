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

    expect(ObservedVersions::current(Release::latestPublished())->jsonSerialize())->toBe([
        'version' => '3.6.2',
        'observed' => 35,
        'confirmedNotObserved' => 4,
        'observedNotConfirmed' => 2,
        'versionUnavailable' => Delegate::query()->active()->whereNull('observed_version')->count(),
        'observedAt' => now()->subHour()->toIso8601String(),
    ]);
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
