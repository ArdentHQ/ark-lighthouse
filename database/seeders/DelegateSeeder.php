<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Delegate;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

class DelegateSeeder extends Seeder
{
    private const int ACTIVE_COUNT = 51;

    private const int RANKED_COUNT = 60;

    private const int RESIGNED_COUNT = 5;

    private const string CLAIMING_USER_EMAIL = 'user@example.com';

    /**
     * Seed fake delegates for local development without reaching the network,
     * then mock claims and notifications on the active set. Each step is
     * skipped once its data exists, so it never mixes with delegates loaded
     * by the SyncDelegates job or with real claims.
     */
    public function run(): void
    {
        if (! Delegate::query()->exists()) {
            $this->seedDelegates();
        }

        if (! Delegate::query()->whereNotNull('user_id')->exists()) {
            $this->seedClaims();
        }
    }

    /**
     * Seed ranked and resigned delegates and mark the top ranks as the active set.
     */
    private function seedDelegates(): void
    {
        foreach (range(1, self::RANKED_COUNT) as $rank) {
            Delegate::factory()->create(['rank' => $rank]);
        }

        Delegate::factory()->count(self::RESIGNED_COUNT)->resigned()->create();

        Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, self::ACTIVE_COUNT);
    }

    /**
     * Claim 7 in every 10 active delegates for the seeded regular user, and
     * mark every other claimed delegate as notified. The unclaimed ones are
     * spread out so the top ranks show a mix of both.
     */
    private function seedClaims(): void
    {
        $user = User::query()->firstWhere('email', self::CLAIMING_USER_EMAIL)
            ?? User::factory()->create(['name' => 'Test User', 'email' => self::CLAIMING_USER_EMAIL]);

        $claimed = Delegate::query()
            ->active()
            ->orderBy('rank')
            ->get()
            ->filter(fn (Delegate $delegate, int $index): bool => ! in_array($index % 10, [2, 5, 8], true))
            ->values();

        Delegate::query()->whereKey($claimed->modelKeys())->update(['user_id' => $user->id]);

        Delegate::query()
            ->whereKey($claimed->filter(fn (Delegate $delegate, int $index): bool => $index % 2 === 0)->modelKeys())
            ->update(['notified_at' => now()]);
    }
}
