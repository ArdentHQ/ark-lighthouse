<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\PeerObservation;
use App\Models\Release;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PeerObservation>
 */
class PeerObservationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $peers = fake()->numberBetween(100, 200);

        return [
            'release_id' => Release::factory()->published(),
            'peers' => $peers,
            'upgraded' => fake()->numberBetween(0, $peers),
        ];
    }
}
