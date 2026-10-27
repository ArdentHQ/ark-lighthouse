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
     * delegates. Run after DelegateSeeder and ReleaseSeeder. Skipped once any
     * upgrade is confirmed, so it never mixes with real confirmations.
     */
    public function run(): void
    {
        $release = Release::latestPublished();

        if ($release === null || DelegateUpgrade::query()->exists()) {
            return;
        }

        $upgraded = Delegate::query()->active()->claimed()->orderBy('rank')->limit(self::UPGRADED_COUNT)->get();

        foreach ($upgraded as $delegate) {
            $delegate->upgrades()->create(['release_id' => $release->id]);
        }
    }
}
