<?php

declare(strict_types=1);

use App\Enums\NewsSource;
use App\Jobs\SyncBlogPosts;
use App\Models\NewsPost;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

const BLOG_URL = 'https://arkscic.com/blog';

/**
 * @param  list<string>  $slugs
 */
function blogListing(array $slugs): string
{
    $cards = implode('', array_map(
        fn (string $slug): string => '<div class="blog-entry-small"><a href="'.BLOG_URL."/{$slug}\"><h3>{$slug}</h3></a></div>",
        $slugs,
    ));

    return '<html><body><a href="https://arkscic.com/authors/someone">Author</a><a href="'.BLOG_URL.'">Blog</a><main>'.$cards.'</main></body></html>';
}

/**
 * @param  array{title?: string, summary?: string, image?: string, date?: string, minutes?: int}  $article
 */
function blogArticle(array $article): string
{
    $meta = '';

    foreach (['og:title' => 'title', 'og:description' => 'summary', 'og:image' => 'image'] as $property => $key) {
        if (isset($article[$key])) {
            $meta .= "<meta property=\"{$property}\" content=\"{$article[$key]}\" />";
        }
    }

    $date = isset($article['date']) ? "<div>{$article['date']}</div>" : '';
    $minutes = isset($article['minutes']) ? "<div>{$article['minutes']} min read</div>" : '';

    return "<html><head>{$meta}</head><body><main>"
        ."<section><div>{$date}{$minutes}</div><h1>Heading</h1></section>"
        .'<section><div>1st Jan 2020</div><div>99 min read</div></section>'
        .'</main></body></html>';
}

/**
 * @param  array<string, string>  $articles
 */
function fakeBlog(string $listing, array $articles = []): void
{
    Http::preventStrayRequests();
    Http::fake([
        BLOG_URL => Http::response($listing),
        ...array_combine(
            array_map(fn (string $slug): string => BLOG_URL."/{$slug}", array_keys($articles)),
            array_map(fn (string $html) => Http::response($html), $articles),
        ),
    ]);
}

it('should store each listed article with its details', function () {
    fakeBlog(blogListing(['mainsail-hardens-up']), [
        'mainsail-hardens-up' => blogArticle([
            'title' => 'Mainsail Hardens Up &amp; More',
            'summary' => "Crash-safe consensus\n and SDKs &amp;amp; a faster EVM.",
            'image' => 'https://arkscic.com/storage/765/mainsail-hardens-up.png',
            'date' => '24th Sep 2026',
            'minutes' => 7,
        ]),
    ]);

    SyncBlogPosts::dispatchSync();

    $post = NewsPost::sole();

    expect($post->source)->toBe(NewsSource::Blog);
    expect($post->external_id)->toBe('mainsail-hardens-up');
    expect($post->title)->toBe('Mainsail Hardens Up & More');
    expect($post->body)->toBe('Crash-safe consensus and SDKs & a faster EVM.');
    expect($post->url)->toBe(BLOG_URL.'/mainsail-hardens-up');
    expect($post->image_url)->toBe('https://arkscic.com/storage/765/mainsail-hardens-up.png');
    expect($post->reading_minutes)->toBe(7);
    expect($post->published_at->toDateTimeString())->toBe('2026-09-24 00:00:00');
});

it('should only fetch articles that are not stored yet', function () {
    NewsPost::factory()->blog()->create(['external_id' => 'known-article']);

    fakeBlog(blogListing(['known-article', 'new-article']), [
        'new-article' => blogArticle(['title' => 'New', 'summary' => 'Summary', 'date' => '3rd Nov 2026']),
    ]);

    SyncBlogPosts::dispatchSync();

    Http::assertNotSent(fn (Request $request): bool => $request->url() === BLOG_URL.'/known-article');
    expect(NewsPost::query()->from(NewsSource::Blog)->pluck('external_id')->sort()->values()->all())->toBe(['known-article', 'new-article']);
});

it('should change nothing when every listed article is already stored', function () {
    $post = NewsPost::factory()->blog()->create(['external_id' => 'known-article']);

    fakeBlog(blogListing(['known-article']));

    SyncBlogPosts::dispatchSync();

    Http::assertSentCount(1);
    expect(NewsPost::sole()->updated_at->equalTo($post->updated_at))->toBeTrue();
});

it('should leave out an article that lacks a title, summary or date', function (array $article) {
    fakeBlog(blogListing(['broken-article', 'good-article']), [
        'broken-article' => blogArticle($article),
        'good-article' => blogArticle(['title' => 'Good', 'summary' => 'Summary', 'date' => '1st Oct 2026']),
    ]);

    SyncBlogPosts::dispatchSync();

    expect(NewsPost::pluck('external_id')->all())->toBe(['good-article']);
})->with([
    'no title' => [['summary' => 'Summary', 'date' => '1st Oct 2026']],
    'no summary' => [['title' => 'Title', 'date' => '1st Oct 2026']],
    'no date' => [['title' => 'Title', 'summary' => 'Summary']],
]);

it('should store an article without an image or reading time', function () {
    fakeBlog(blogListing(['plain-article']), [
        'plain-article' => blogArticle(['title' => 'Plain', 'summary' => 'Summary', 'date' => '2nd Oct 2026']),
    ]);

    SyncBlogPosts::dispatchSync();

    expect(NewsPost::sole())
        ->image_url->toBeNull()
        ->reading_minutes->toBeNull();
});

it('should fail when the blog page lists no articles', function () {
    fakeBlog('<html><body><main>Coming soon</main></body></html>');

    expect(fn () => SyncBlogPosts::dispatchSync())->toThrow(UnexpectedValueException::class);
});

it('should keep stored articles when the blog fails to load', function () {
    $post = NewsPost::factory()->blog()->create();

    Sleep::fake();
    Http::preventStrayRequests();
    Http::fake([BLOG_URL => Http::response('', 500)]);

    expect(fn () => SyncBlogPosts::dispatchSync())->toThrow(RequestException::class);

    $this->assertModelExists($post);
});

it('should be scheduled to run hourly', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn (Event $event): bool => $event->description === SyncBlogPosts::class);

    expect($event?->expression)->toBe('0 * * * *');
});
