<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ReleaseType;
use App\Models\Release;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Release>
 */
class ReleaseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $version = fake()->unique()->semver();

        return [
            'version' => $version,
            'title' => "Core release v{$version}",
            'github_url' => "https://github.com/ArkEcosystem/core/releases/tag/{$version}",
            'type' => ReleaseType::Regular,
            'notes' => fake()->paragraph(),
            'changelog' => fake()->paragraph(),
            'notify_delegates' => true,
            'published_at' => null,
        ];
    }

    /**
     * Indicate that the release has been published.
     */
    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'published_at' => now(),
        ]);
    }
}
