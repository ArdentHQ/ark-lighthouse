<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Delegate;
use App\Models\DelegateUpgrade;
use App\Models\Release;
use Illuminate\Database\Seeder;

class DelegateUpgradeSeeder extends Seeder
{
    private const int UPGRADED_COUNT = 41;

    /**
     * Confirm the latest published release for the top claimed active
     * delegates, spread evenly from the day after it was published until now.
     * Run after DelegateSeeder and ReleaseSeeder. Skipped once any upgrade is
     * confirmed, so it never mixes with real confirmations.
     */
    public function run(): void
    {
        $release = Release::latestPublished();

        if ($release === null || DelegateUpgrade::query()->exists()) {
            return;
        }

        $upgraded = Delegate::query()->active()->claimed()->orderBy('rank')->limit(self::UPGRADED_COUNT)->get();

        $firstConfirmationDay = ($release->published_at ?? now())->copy()->addDay()->startOfDay()->min(now());
        $secondsToConfirm = (int) $firstConfirmationDay->diffInSeconds(now());

        foreach ($upgraded as $index => $delegate) {
            $confirmedAt = $firstConfirmationDay->copy()->addSeconds(intdiv($secondsToConfirm * ($index + 1), $upgraded->count()));

            $delegate->upgrades()->make(['release_id' => $release->id])
                ->forceFill(['created_at' => $confirmedAt, 'updated_at' => $confirmedAt])
                ->save();
        }
    }
}
