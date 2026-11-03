<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\NewsSource;
use App\Models\NewsPost;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use UnexpectedValueException;

class SyncXPosts implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    private const int MAX_RESULTS = 10;

    /**
     * The number of seconds after which the job's unique lock will be released.
     */
    public int $uniqueFor = 3600;

    /**
     * Store the newest original posts from ARK's X account.
     *
     * Every read is billed by X, so only posts newer than the latest stored
     * one are requested, and the account id is looked up once and cached.
     * Without a bearer token the job does nothing.
     */
    public function handle(): void
    {
        $token = config('services.x.bearer_token');

        if (! is_string($token) || $token === '') {
            return;
        }

        $handle = config()->string('services.ark.x_handle');
        $client = Http::baseUrl(config()->string('services.x.api_url'))
            ->withToken($token)
            ->acceptJson()
            ->timeout(10)
            ->retry(3, 1000);

        $posts = $this->fetchPosts($client, $this->userId($client, $handle));

        if ($posts === []) {
            return;
        }

        NewsPost::upsert(
            array_map(fn (array $post): array => [
                'source' => NewsSource::X->value,
                'external_id' => $post['id'],
                'body' => html_entity_decode($post['note_tweet']['text'] ?? $post['text'], ENT_QUOTES | ENT_HTML5),
                'url' => "https://x.com/{$handle}/status/{$post['id']}",
                'published_at' => Carbon::parse($post['created_at']),
            ], $posts),
            ['source', 'external_id'],
            ['body', 'url', 'published_at'],
        );
    }

    private function userId(PendingRequest $client, string $handle): string
    {
        return Cache::rememberForever("x-user-id:{$handle}", function () use ($client, $handle): string {
            $id = $client->get("users/by/username/{$handle}")->json('data.id');

            if (! is_string($id) || $id === '') {
                throw new UnexpectedValueException("X has no account named {$handle}.");
            }

            return $id;
        });
    }

    /**
     * @return list<array{id: string, text: string, created_at: string, note_tweet?: array{text: string}}>
     */
    private function fetchPosts(PendingRequest $client, string $userId): array
    {
        $latestId = NewsPost::latestFrom(NewsSource::X, 1)->first()?->external_id;

        $posts = $client->get("users/{$userId}/tweets", array_filter([
            'max_results' => self::MAX_RESULTS,
            'exclude' => 'replies,retweets',
            'tweet.fields' => 'created_at,note_tweet',
            'since_id' => $latestId !== null && ctype_digit($latestId) ? $latestId : null,
        ]))->json('data', []);

        if (! $this->isPostList($posts)) {
            throw new UnexpectedValueException('The X posts response is malformed.');
        }

        return $posts;
    }

    /**
     * @phpstan-assert-if-true list<array{id: string, text: string, created_at: string, note_tweet?: array{text: string}}> $posts
     */
    private function isPostList(mixed $posts): bool
    {
        return is_array($posts)
            && array_is_list($posts)
            && array_all($posts, fn (mixed $post): bool => is_array($post)
                && is_string($post['id'] ?? null)
                && is_string($post['text'] ?? null)
                && is_string($post['created_at'] ?? null));
    }
}
