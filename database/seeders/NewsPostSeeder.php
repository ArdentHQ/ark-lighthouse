<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\NewsSource;
use App\Models\NewsPost;
use Illuminate\Database\Seeder;

class NewsPostSeeder extends Seeder
{
    /**
     * Seed recent articles from ARK's blog.
     */
    public function run(): void
    {
        $posts = [
            [
                'source' => NewsSource::Blog,
                'external_id' => 'mainsail-hardens-up-consensus-safety-evm-performance-and-an-upcoming-testnet-reset',
                'title' => 'Mainsail Hardens Up: Consensus Safety, EVM Performance and an Upcoming Testnet Reset',
                'body' => 'Crash-safe consensus, fairer validator selection with RANDAO, a faster EVM and an upcoming testnet reset.',
                'url' => 'https://arkscic.com/blog/mainsail-hardens-up-consensus-safety-evm-performance-and-an-upcoming-testnet-reset',
                'image_url' => 'https://arkscic.com/storage/765/mainsail-hardens-up.png',
                'reading_minutes' => 7,
                'published_at' => now()->subDays(2),
            ],
        ];

        foreach ($posts as $post) {
            NewsPost::query()->updateOrCreate(
                ['source' => $post['source'], 'external_id' => $post['external_id']],
                $post,
            );
        }
    }
}
