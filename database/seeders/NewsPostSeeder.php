<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\NewsSource;
use App\Models\NewsPost;
use Illuminate\Database\Seeder;

class NewsPostSeeder extends Seeder
{
    /**
     * Seed recent posts from ARK's X account and blog.
     */
    public function run(): void
    {
        $posts = [
            [
                'source' => NewsSource::X,
                'external_id' => 'core-release-announcement',
                'body' => 'Network update: a new Core release is now available. Active delegates should upgrade before the next milestone activates.',
                'url' => 'https://x.com/arkecosystem',
                'published_at' => now()->subHours(4),
            ],
            [
                'source' => NewsSource::X,
                'external_id' => 'milestone-estimates-update',
                'body' => 'New milestone estimates have been updated based on current block times.',
                'url' => 'https://x.com/arkecosystem',
                'published_at' => now()->subDay(),
            ],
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
