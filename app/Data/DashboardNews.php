<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\NewsSource;
use App\Http\Resources\NewsPostResource;
use App\Models\NewsPost;
use App\Models\Release;
use Illuminate\Http\Request;

/**
 * The latest posts from ARK's X account and blog, with guides for running a
 * node, as shown beside the user dashboard.
 */
final readonly class DashboardNews
{
    private const int X_POST_LIMIT = 2;

    /**
     * @return array{
     *     x: array{handle: string, url: string, posts: list<array<string, mixed>>},
     *     blog: array{url: string, post: array<string, mixed>|null},
     *     guides: list<array{title: string, url: string}>,
     * }
     */
    public static function toArray(Request $request): array
    {
        $handle = config()->string('services.ark.x_handle');
        $latestBlogPost = NewsPost::latestFrom(NewsSource::Blog, 1)->first();

        return [
            'x' => [
                'handle' => $handle,
                'url' => "https://x.com/{$handle}",
                'posts' => array_values(NewsPostResource::collection(NewsPost::latestFrom(NewsSource::X, self::X_POST_LIMIT))->resolve($request)),
            ],
            'blog' => [
                'url' => config()->string('services.ark.blog_url'),
                'post' => $latestBlogPost === null ? null : new NewsPostResource($latestBlogPost)->resolve($request),
            ],
            'guides' => self::guides(),
        ];
    }

    /**
     * The configured guides, with the upgrade guide for the latest release
     * second when one is published.
     *
     * @return list<array{title: string, url: string}>
     */
    private static function guides(): array
    {
        /** @var list<array{title: string, url: string}> $guides */
        $guides = config()->array('services.ark.node_guides');
        $release = Release::latestPublished();

        if ($release?->github_url === null) {
            return $guides;
        }

        return [
            ...array_slice($guides, 0, 1),
            ['title' => __('Upgrade guide for :version', ['version' => $release->version]), 'url' => $release->github_url],
            ...array_slice($guides, 1),
        ];
    }
}
