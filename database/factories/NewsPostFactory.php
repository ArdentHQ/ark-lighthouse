<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\NewsSource;
use App\Models\NewsPost;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NewsPost>
 */
class NewsPostFactory extends Factory
{
    /**
     * Define the model's default state, a post on X.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $externalId = (string) fake()->unique()->numberBetween(1_000_000_000, 9_999_999_999);

        return [
            'source' => NewsSource::X,
            'external_id' => $externalId,
            'title' => null,
            'body' => fake()->sentence(16),
            'url' => "https://x.com/arkecosystem/status/{$externalId}",
            'image_url' => null,
            'reading_minutes' => null,
            'published_at' => fake()->dateTimeBetween('-1 week'),
        ];
    }

    /**
     * Indicate that the post is a blog article.
     */
    public function blog(): static
    {
        return $this->state(function (array $attributes): array {
            $slug = fake()->unique()->slug(4);

            return [
                'source' => NewsSource::Blog,
                'external_id' => $slug,
                'title' => fake()->sentence(4),
                'body' => fake()->sentence(20),
                'url' => "https://arkscic.com/blog/{$slug}",
                'image_url' => null,
                'reading_minutes' => fake()->numberBetween(2, 10),
            ];
        });
    }
}
