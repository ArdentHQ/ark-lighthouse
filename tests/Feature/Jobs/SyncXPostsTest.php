<?php

declare(strict_types=1);

use App\Enums\NewsSource;
use App\Jobs\SyncXPosts;
use App\Models\NewsPost;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

const X_USER_ID = '1234567890';

/**
 * @param  array<string, mixed>  $postsBody
 */
function fakeXPosts(array $postsBody, int $status = 200): void
{
    config()->set('services.x.bearer_token', 'secret-token');

    Http::preventStrayRequests();
    Http::fake([
        'api.x.com/2/users/by/username/arkecosystem' => Http::response(['data' => ['id' => X_USER_ID, 'username' => 'arkecosystem']]),
        'api.x.com/2/users/'.X_USER_ID.'/tweets*' => Http::response($postsBody, $status),
    ]);
}

it('should store the latest posts from the account', function () {
    fakeXPosts(['data' => [
        ['id' => '1985000000000000002', 'text' => 'Core 9.1 is out &amp; ready', 'created_at' => '2026-11-02T10:00:00.000Z'],
        ['id' => '1985000000000000001', 'text' => 'Short cut…', 'created_at' => '2026-11-01T09:30:00.000Z', 'note_tweet' => ['text' => 'The whole long post text']],
    ]]);

    SyncXPosts::dispatchSync();

    $posts = NewsPost::query()->orderByDesc('published_at')->get();

    expect($posts)->toHaveCount(2);
    expect($posts[0])
        ->source->toBe(NewsSource::X)
        ->external_id->toBe('1985000000000000002')
        ->body->toBe('Core 9.1 is out & ready')
        ->url->toBe('https://x.com/arkecosystem/status/1985000000000000002')
        ->published_at->toIso8601String()->toBe('2026-11-02T10:00:00+00:00');
    expect($posts[1]->body)->toBe('The whole long post text');

    Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer secret-token')
        && str_contains($request->url(), '/tweets')
        && $request['exclude'] === 'replies,retweets');
});

it('should only request posts newer than the latest stored one', function () {
    NewsPost::factory()->create(['external_id' => '1985000000000000001', 'published_at' => now()]);
    NewsPost::factory()->create(['external_id' => '1984000000000000000', 'published_at' => now()->subDay()]);

    fakeXPosts(['meta' => ['result_count' => 0]]);

    SyncXPosts::dispatchSync();

    expect(NewsPost::count())->toBe(2);

    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/tweets')
        && $request['since_id'] === '1985000000000000001');
});

it('should update a post that is already stored', function () {
    $post = NewsPost::factory()->create(['external_id' => '1985000000000000001', 'body' => 'Old text']);

    fakeXPosts(['data' => [
        ['id' => '1985000000000000001', 'text' => 'Edited text', 'created_at' => '2026-11-01T09:30:00.000Z'],
    ]]);

    SyncXPosts::dispatchSync();

    expect(NewsPost::count())->toBe(1);
    expect($post->fresh()->body)->toBe('Edited text');
});

it('should do nothing without a bearer token', function () {
    config()->set('services.x.bearer_token', null);

    Http::preventStrayRequests();
    Http::fake();

    SyncXPosts::dispatchSync();

    Http::assertNothingSent();
    expect(NewsPost::count())->toBe(0);
});

it('should keep stored posts when the request fails', function () {
    $post = NewsPost::factory()->create();

    Sleep::fake();
    fakeXPosts([], status: 503);

    expect(fn () => SyncXPosts::dispatchSync())->toThrow(RequestException::class);

    $this->assertModelExists($post);
});

it('should reject a malformed response', function () {
    fakeXPosts(['data' => [['id' => '1', 'text' => 'No date']]]);

    expect(fn () => SyncXPosts::dispatchSync())->toThrow(UnexpectedValueException::class);

    expect(NewsPost::count())->toBe(0);
});

it('should be scheduled to run hourly', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn (Event $event): bool => $event->description === SyncXPosts::class);

    expect($event?->expression)->toBe('0 * * * *');
});
