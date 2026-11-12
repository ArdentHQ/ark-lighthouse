<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Milestone;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Milestone>
 */
class MilestoneFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'height' => fake()->unique()->numberBetween(1, 50_000_000),
            'settings' => ['reward' => fake()->numberBetween(0, 200_000_000)],
        ];
    }

    public function removed(): static
    {
        return $this->state(fn (): array => ['removed_at' => now()]);
    }
}
