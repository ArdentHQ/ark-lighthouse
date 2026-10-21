<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Delegate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Delegate>
 */
class DelegateFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'username' => fake()->unique()->userName(),
            'address' => 'A'.fake()->unique()->regexify('[1-9A-HJ-NP-Za-km-z]{33}'),
            'public_key' => fake()->randomElement(['02', '03']).fake()->unique()->regexify('[0-9a-f]{64}'),
            'rank' => fake()->unique()->numberBetween(1, 2000),
            'is_resigned' => false,
        ];
    }

    /**
     * Indicate that the delegate has resigned.
     */
    public function resigned(): static
    {
        return $this->state(fn (array $attributes) => [
            'rank' => null,
            'is_resigned' => true,
        ]);
    }
}
