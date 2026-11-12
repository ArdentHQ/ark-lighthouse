<?php

declare(strict_types=1);

use App\Models\Delegate;
use App\Models\Release;
use App\Models\ReleaseNotification;
use Database\Seeders\DelegateSeeder;
use Database\Seeders\ReleaseNotificationSeeder;
use Database\Seeders\ReleaseSeeder;

it('should mark half of the claimed active delegates as emailed about the latest release', function () {
    $this->seed([DelegateSeeder::class, ReleaseSeeder::class, ReleaseNotificationSeeder::class]);

    $expected = Delegate::query()->active()->claimed()->orderBy('rank')->get()
        ->filter(fn (Delegate $delegate, int $index): bool => $index % 2 === 0)
        ->count();

    expect(ReleaseNotification::query()->whereBelongsTo(Release::latestPublished())->count())->toBe($expected)
        ->and(Delegate::query()->unclaimed()->whereHas('releaseNotifications')->exists())->toBeFalse();
});

it('should not seed emails without a published release', function () {
    $this->seed([DelegateSeeder::class, ReleaseNotificationSeeder::class]);

    expect(ReleaseNotification::query()->exists())->toBeFalse();
});

it('should not seed emails once one is recorded', function () {
    $this->seed([DelegateSeeder::class, ReleaseSeeder::class]);
    ReleaseNotification::factory()->for(Release::latestPublished())->create();

    $this->seed(ReleaseNotificationSeeder::class);

    expect(ReleaseNotification::query()->count())->toBe(1);
});
