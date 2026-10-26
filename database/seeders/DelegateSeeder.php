<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Delegate;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

class DelegateSeeder extends Seeder
{
    private const int ACTIVE_COUNT = 51;

    private const int RANKED_COUNT = 60;

    private const int RESIGNED_COUNT = 5;

    /**
     * Seed fake delegates for local development without reaching the network,
     * and mark the top ranks as the active set. Skipped once delegates exist
     * so fake rows never mix with ones loaded by the SyncDelegates job.
     */
    public function run(): void
    {
        if (Delegate::query()->exists()) {
            return;
        }

        foreach (range(1, self::RANKED_COUNT) as $rank) {
            Delegate::factory()->create(['rank' => $rank]);
        }

        Delegate::factory()->count(self::RESIGNED_COUNT)->resigned()->create();

        Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, self::ACTIVE_COUNT);
    }
}
