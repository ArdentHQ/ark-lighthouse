<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\PeerUpgradeDay;
use App\Models\Release;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PeerUpgradeDay>
 */
class PeerUpgradeDayFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'release_id' => Release::factory()->published(),
            'date' => fake()->unique()->date(),
            'percentage' => fake()->randomFloat(2, 0, 100),
        ];
    }
}
