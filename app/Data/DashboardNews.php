<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\NewsSource;
use App\Http\Resources\NewsPostResource;
use App\Models\NewsPost;
use Illuminate\Http\Request;

/**
 * The latest article from ARK's blog, with guides for running a node, as
 * shown beside the user dashboard.
 */
final readonly class DashboardNews
{
    /**
     * @return array{
     *     blog: array{url: string, post: array<string, mixed>|null},
     *     guides: list<array{title: string, url: string}>,
     * }
     */
    public static function toArray(Request $request): array
    {
        $latestBlogPost = NewsPost::latestFrom(NewsSource::Blog, 1)->first();

        return [
            'blog' => [
                'url' => config()->string('services.ark.blog_url'),
                'post' => $latestBlogPost === null ? null : new NewsPostResource($latestBlogPost)->resolve($request),
            ],
            'guides' => self::guides(),
        ];
    }

    /**
     * The configured guides for running a node.
     *
     * @return list<array{title: string, url: string}>
     */
    private static function guides(): array
    {
        $profile = config()->string('networks.profile');

        /** @var list<array{title: string, url: string}> $guides */
        $guides = config()->array("networks.{$profile}.node_guides");

        return $guides;
    }
}
