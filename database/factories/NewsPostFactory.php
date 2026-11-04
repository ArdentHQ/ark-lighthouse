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
     * Define the model's default state, an article on ARK's blog.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $slug = fake()->unique()->slug(4);

        return [
            'source' => NewsSource::Blog,
            'external_id' => $slug,
            'title' => fake()->sentence(4),
            'body' => fake()->sentence(20),
            'url' => "https://arkscic.com/blog/{$slug}",
            'image_url' => null,
            'reading_minutes' => fake()->numberBetween(2, 10),
            'published_at' => fake()->dateTimeBetween('-1 week'),
        ];
    }
}
