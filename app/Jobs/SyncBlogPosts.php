<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\NewsSource;
use App\Models\NewsPost;
use Dom\HTMLDocument;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use UnexpectedValueException;

class SyncBlogPosts implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    /**
     * The number of seconds after which the job's unique lock will be released.
     */
    public int $uniqueFor = 3600;

    /**
     * Store the articles listed on ARK's blog that are not stored yet.
     *
     * The blog has no API or feed, so the listing page gives the article
     * links and each article's own page gives its details. An article whose
     * page lacks a title, summary or date is reported and left out.
     */
    public function handle(): void
    {
        $blogUrl = rtrim(config()->string('services.ark.blog_url'), '/');
        $slugs = $this->listedSlugs($this->fetchDocument($blogUrl), $blogUrl);

        if ($slugs === []) {
            throw new UnexpectedValueException('The blog page lists no articles.');
        }

        $storedSlugs = NewsPost::query()
            ->from(NewsSource::Blog)
            ->whereIn('external_id', $slugs)
            ->pluck('external_id')
            ->all();

        $rows = [];

        foreach (array_diff($slugs, $storedSlugs) as $slug) {
            $url = "{$blogUrl}/{$slug}";
            $row = $this->articleRow($this->fetchDocument($url), $slug, $url);

            if ($row === null) {
                report(new UnexpectedValueException("The blog article {$url} lacks a title, summary or date."));

                continue;
            }

            $rows[] = $row;
        }

        if ($rows === []) {
            return;
        }

        NewsPost::upsert(
            $rows,
            ['source', 'external_id'],
            ['title', 'body', 'url', 'image_url', 'reading_minutes', 'published_at'],
        );
    }

    private function fetchDocument(string $url): HTMLDocument
    {
        $html = Http::timeout(10)
            ->retry(3, 1000)
            ->get($url)
            ->body();

        return HTMLDocument::createFromString($html, LIBXML_NOERROR);
    }

    /**
     * @return list<string>
     */
    private function listedSlugs(HTMLDocument $document, string $blogUrl): array
    {
        $slugs = [];
        $articlePath = '#^'.preg_quote((string) parse_url($blogUrl, PHP_URL_PATH), '#').'/([a-z0-9-]+)/?$#';

        foreach ($document->querySelectorAll('a[href]') as $link) {
            $path = parse_url((string) $link->getAttribute('href'), PHP_URL_PATH);

            if (is_string($path) && preg_match($articlePath, $path, $matches) === 1) {
                $slugs[$matches[1]] = true;
            }
        }

        return array_keys($slugs);
    }

    /**
     * The article's date and reading time sit in its header, the first
     * section of the page; later sections list other articles with theirs.
     *
     * @return array{source: string, external_id: string, title: string, body: string, url: string, image_url: string|null, reading_minutes: int|null, published_at: Carbon}|null
     */
    private function articleRow(HTMLDocument $document, string $slug, string $url): ?array
    {
        $title = $this->metaContent($document, 'og:title');
        $summary = $this->metaContent($document, 'og:description');
        $date = $this->headerMatch($document, '/^(\d{1,2})(?:st|nd|rd|th) ([A-Z][a-z]{2}) (\d{4})$/');

        if ($title === null || $summary === null || $date === null) {
            return null;
        }

        $minutes = $this->headerMatch($document, '/^(\d+) min read$/');

        return [
            'source' => NewsSource::Blog->value,
            'external_id' => $slug,
            'title' => $title,
            'body' => $summary,
            'url' => $url,
            'image_url' => $this->metaContent($document, 'og:image'),
            'reading_minutes' => $minutes === null ? null : (int) $minutes[1],
            'published_at' => Carbon::createFromFormat('!j M Y', "{$date[1]} {$date[2]} {$date[3]}"),
        ];
    }

    /**
     * @return array<int, string>|null
     */
    private function headerMatch(HTMLDocument $document, string $pattern): ?array
    {
        foreach ($document->querySelectorAll('main section:first-of-type div') as $element) {
            if (preg_match($pattern, trim((string) $element->textContent), $matches) === 1) {
                return $matches;
            }
        }

        return null;
    }

    /**
     * The blog escapes some summaries twice and keeps their line breaks.
     */
    private function metaContent(HTMLDocument $document, string $property): ?string
    {
        $content = (string) $document->querySelector("meta[property=\"{$property}\"]")?->getAttribute('content');
        $content = trim((string) preg_replace('/\s+/u', ' ', html_entity_decode($content, ENT_QUOTES | ENT_HTML5)));

        return $content === '' ? null : $content;
    }
}
