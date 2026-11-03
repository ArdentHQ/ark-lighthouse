<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            DeveloperSeeder::class,
            DelegateSeeder::class,
            MilestoneSeeder::class,
            ReleaseSeeder::class,
            ReleaseNotificationSeeder::class,
            DelegateUpgradeSeeder::class,
            DelegateObservationSeeder::class,
            PeerSeeder::class,
            NewsPostSeeder::class,
        ]);
    }
}
