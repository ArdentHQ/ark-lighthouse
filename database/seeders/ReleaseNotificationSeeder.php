<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Delegate;
use App\Models\Release;
use App\Models\ReleaseNotification;
use Illuminate\Database\Seeder;

class ReleaseNotificationSeeder extends Seeder
{
    /**
     * Mark every other claimed active delegate as emailed about the latest
     * published release. Run after DelegateSeeder and ReleaseSeeder. Skipped
     * once any email is recorded, so it never mixes with real sends.
     */
    public function run(): void
    {
        $release = Release::latestPublished();

        if ($release === null || ReleaseNotification::query()->exists()) {
            return;
        }

        Delegate::query()
            ->active()
            ->claimed()
            ->orderBy('rank')
            ->get()
            ->filter(fn (Delegate $delegate, int $index): bool => $index % 2 === 0)
            ->each(fn (Delegate $delegate) => $delegate->releaseNotifications()->create(['release_id' => $release->id]));
    }
}
