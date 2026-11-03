<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Delegate;
use App\Models\Release;
use App\Models\ReleaseNotification;
use App\Models\User;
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
            ->with('users')
            ->orderBy('rank')
            ->get()
            ->filter(fn (Delegate $delegate, int $index): bool => $index % 2 === 0)
            ->each(fn (Delegate $delegate) => $delegate->users->each(fn (User $user) => $delegate->releaseNotifications()->create([
                'user_id' => $user->id,
                'release_id' => $release->id,
            ])));
    }
}
