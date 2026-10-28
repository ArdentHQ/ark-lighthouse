<?php

declare(strict_types=1);

namespace App\Data;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

readonly class GitHubRelease
{
    public const string URL_PATTERN = '#^https://github\.com/(?<owner>[\w.-]+)/(?<repository>[\w.-]+)/releases/tag/(?<tag>[\w.+-]+)$#';

    private function __construct(
        public string $version,
        public string $name,
        public string $changelog,
    ) {}

    /**
     * Only successful lookups are cached, so a release published after a
     * failed lookup is picked up on the next attempt.
     */
    public static function fromUrl(string $url): ?self
    {
        if (preg_match(self::URL_PATTERN, $url, $matches) !== 1) {
            return null;
        }

        /** @var array{tag_name: string, name: string|null, body: string|null}|null $release */
        $release = Cache::remember(
            'github-release:'.$url,
            now()->addMinutes(10),
            fn (): ?array => self::fetch($matches['owner'], $matches['repository'], $matches['tag']),
        );

        if ($release === null) {
            return null;
        }

        return new self(
            version: preg_replace('/^v/', '', $release['tag_name']) ?? $release['tag_name'],
            name: $release['name'] ?? $release['tag_name'],
            changelog: self::withoutGeneratedBoilerplate($release['body'] ?? ''),
        );
    }

    /**
     * GitHub's generated release notes open with a "What's Changed" heading
     * and end with a "**Full Changelog**: <compare url>" line, neither of
     * which says anything the upgrade block doesn't already show.
     */
    private static function withoutGeneratedBoilerplate(string $body): string
    {
        $patterns = [
            '/^#+\s*What\'s Changed\s*$/mi',
            '/^\*\*Full Changelog\*\*:?\s*\S*\s*$/mi',
        ];

        return trim(preg_replace($patterns, '', $body) ?? $body);
    }

    /**
     * @return array{tag_name: string, name: string|null, body: string|null}|null
     */
    private static function fetch(string $owner, string $repository, string $tag): ?array
    {
        try {
            $response = Http::acceptJson()
                ->withHeaders(['Accept' => 'application/vnd.github+json'])
                ->when(config('services.github.token'), fn ($request, string $token) => $request->withToken($token))
                ->timeout(10)
                ->get("https://api.github.com/repos/{$owner}/{$repository}/releases/tags/{$tag}");
        } catch (ConnectionException) {
            return null;
        }

        if (! $response->successful() || ! is_string($response->json('tag_name'))) {
            return null;
        }

        return [
            'tag_name' => $response->json('tag_name'),
            'name' => $response->json('name'),
            'body' => $response->json('body'),
        ];
    }
}
