<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Delegate;
use App\Models\DelegateUpgrade;
use App\Models\Release;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;

class DelegateUpgradeSeeder extends Seeder
{
    private const int UPGRADED_COUNT = 41;

    private const string PREVIOUS_VERSION = '3.5.0';

    /**
     * Confirm the latest published release for the top claimed active
     * delegates, spread evenly from the day after it was published until now,
     * and set the versions observed on-chain across the active set.
     * Run after DelegateSeeder and ReleaseSeeder. Skipped once any upgrade is
     * confirmed, so it never mixes with real confirmations.
     */
    public function run(): void
    {
        $release = Release::latestPublished();

        if ($release === null || DelegateUpgrade::query()->exists()) {
            return;
        }

        $active = Delegate::query()->active()->orderBy('rank')->get();
        $upgraded = $active->whereNotNull('user_id')->take(self::UPGRADED_COUNT)->values();
        $notUpgraded = $active->diff($upgraded)->values();

        $firstConfirmationDay = ($release->published_at ?? now())->copy()->addDay()->startOfDay()->min(now());
        $secondsToConfirm = (int) $firstConfirmationDay->diffInSeconds(now());

        foreach ($upgraded as $index => $delegate) {
            $confirmedAt = $firstConfirmationDay->copy()->addSeconds(intdiv($secondsToConfirm * ($index + 1), $upgraded->count()));

            $delegate->upgrades()->make(['release_id' => $release->id])
                ->forceFill(['created_at' => $confirmedAt, 'updated_at' => $confirmedAt])
                ->save();
        }

        $this->observe($upgraded, [$release->version => 32, self::PREVIOUS_VERSION => 6]);
        $this->observe($notUpgraded, [$release->version => 2, self::PREVIOUS_VERSION => 5]);
    }

    /**
     * Give the delegates, in order, the number of each observed version, and
     * leave the rest without one.
     *
     * @param  Collection<int, Delegate>  $delegates
     * @param  array<string, int>  $countsByVersion
     */
    private function observe(Collection $delegates, array $countsByVersion): void
    {
        $remaining = $delegates;

        foreach ($countsByVersion as $version => $count) {
            Delegate::query()
                ->whereKey($remaining->take($count)->modelKeys())
                ->update(['observed_version' => (string) $version, 'observed_at' => now()]);

            $remaining = $remaining->skip($count)->values();
        }
    }
}
