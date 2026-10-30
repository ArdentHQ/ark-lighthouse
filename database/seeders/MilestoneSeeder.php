<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Data\BlockRate;
use App\Models\Milestone;
use Illuminate\Database\Seeder;

class MilestoneSeeder extends Seeder
{
    private const int MILESTONE_COUNT = 3;

    private const int BLOCKS_BETWEEN_MILESTONES = 20_000;

    /**
     * Milestones are placed above the chain height, since only those can be
     * linked to a release.
     */
    public function run(): void
    {
        $blockRate = BlockRate::current();

        if ($blockRate === null || Milestone::query()->availableAbove($blockRate->height)->exists()) {
            return;
        }

        $nextRoundHeight = (intdiv($blockRate->height, self::BLOCKS_BETWEEN_MILESTONES) + 1) * self::BLOCKS_BETWEEN_MILESTONES;

        foreach (range(0, self::MILESTONE_COUNT - 1) as $index) {
            Milestone::factory()->create([
                'height' => $nextRoundHeight + $index * self::BLOCKS_BETWEEN_MILESTONES,
            ]);
        }
    }
}
