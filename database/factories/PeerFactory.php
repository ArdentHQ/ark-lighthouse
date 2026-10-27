<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Peer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Peer>
 */
class PeerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ip' => fake()->unique()->ipv4(),
            'port' => 4001,
            'version' => fake()->semver(),
        ];
    }
}
