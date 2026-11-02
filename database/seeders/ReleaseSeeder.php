<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\ReleaseType;
use App\Models\Release;
use Illuminate\Database\Seeder;

class ReleaseSeeder extends Seeder
{
    private const string VERSION = '3.13.0';

    private const int PUBLISHED_DAYS_AGO = 10;

    /**
     * Seed a published release for local development, so the admin overview
     * shows the adoption data instead of the "no published release" state.
     * Skipped once a published release exists.
     */
    public function run(): void
    {
        if (Release::query()->published()->exists()) {
            return;
        }

        Release::query()->updateOrCreate(['version' => self::VERSION], [
            'title' => 'Core release v'.self::VERSION,
            'github_url' => 'https://github.com/ArkEcosystem/core/releases/tag/'.self::VERSION,
            'type' => ReleaseType::Regular,
            'notes' => 'Disables all Magistrate transactions from the milestones and updates crypto-networks to 2.0.2.',
            'changelog' => implode("\n", [
                '* feat(crypto-magistrate-transactions): disable all MagistrateTransactions from milestones (#4869)',
                '* deps: update crypto-networks to 2.0.2 (#4869)',
                '* release: 3.13.0 (#4874)',
            ]),
            'published_at' => now()->subDays(self::PUBLISHED_DAYS_AGO),
        ]);
    }
}
