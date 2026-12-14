<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Delegate;
use App\Models\Release;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

class DelegateObservationSeeder extends Seeder
{
    private const string OUTDATED_VERSION = '3.6.1';

    private const int OBSERVED_NOT_CONFIRMED_COUNT = 2;

    private const int OUTDATED_NOT_CONFIRMED_COUNT = 2;

    /**
     * Mock the versions observed on-chain for the active set, so the admin
     * overview shows every observed count. Run after DelegateUpgradeSeeder.
     * Skipped once any version is observed, so it never mixes with the
     * ObserveDelegateVersions job.
     */
    public function run(): void
    {
        $release = Release::latestPublished();

        if ($release === null || Delegate::query()->whereNotNull('observed_version')->exists()) {
            return;
        }

        $this->seedConfirmed(Delegate::query()->active()->upgradedTo($release)->orderBy('rank')->get(), $release->version);
        $this->seedNotConfirmed(Delegate::query()->active()->notUpgradedTo($release)->orderBy('rank')->get(), $release->version);

        Cache::forever(Delegate::VERSIONS_OBSERVED_AT_CACHE_KEY, now()->subHour()->toIso8601String());
    }

    /**
     * Observe most confirmed delegates on the release, but 1 in every 10 on
     * an outdated version and another 1 in every 10 not at all.
     *
     * @param  Collection<int, Delegate>  $delegates
     */
    private function seedConfirmed(Collection $delegates, string $version): void
    {
        foreach ($delegates->values() as $index => $delegate) {
            if ($index % 10 === 4) {
                continue;
            }

            $this->observe($delegate, $index % 10 === 9 ? self::OUTDATED_VERSION : $version);
        }
    }

    /**
     * Observe the top unconfirmed delegates on the release, the next few on an
     * outdated version, and leave the rest unobserved.
     *
     * @param  Collection<int, Delegate>  $delegates
     */
    private function seedNotConfirmed(Collection $delegates, string $version): void
    {
        $delegates->take(self::OBSERVED_NOT_CONFIRMED_COUNT)
            ->each(fn (Delegate $delegate) => $this->observe($delegate, $version));

        $delegates->slice(self::OBSERVED_NOT_CONFIRMED_COUNT, self::OUTDATED_NOT_CONFIRMED_COUNT)
            ->each(fn (Delegate $delegate) => $this->observe($delegate, self::OUTDATED_VERSION));
    }

    private function observe(Delegate $delegate, string $version): void
    {
        $delegate->forceFill([
            'observed_ip' => fake()->unique()->ipv4(),
            'observed_version' => $version,
        ])->save();
    }
}
