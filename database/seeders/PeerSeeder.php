<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Peer;
use App\Models\Release;
use Illuminate\Database\Seeder;

class PeerSeeder extends Seeder
{
    private const int PEER_COUNT = 247;

    private const int ON_LATEST_VERSION_COUNT = 169;

    private const string PREVIOUS_VERSION = '3.5.0';

    /**
     * Seed the network's peers for local development, most of them on the
     * latest published release. Run after ReleaseSeeder. Skipped once any
     * peer exists, so it never mixes with synced peers.
     */
    public function run(): void
    {
        $latestVersion = Release::latestPublishedVersion();

        if ($latestVersion === null || Peer::query()->exists()) {
            return;
        }

        Peer::factory()->count(self::ON_LATEST_VERSION_COUNT)->create(['version' => $latestVersion]);
        Peer::factory()->count(self::PEER_COUNT - self::ON_LATEST_VERSION_COUNT)->create(['version' => self::PREVIOUS_VERSION]);
    }
}
