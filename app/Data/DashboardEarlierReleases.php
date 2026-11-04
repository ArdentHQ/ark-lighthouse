<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Release;

/**
 * The published releases shown on the user dashboard, most recent first. The
 * latest one is left out while the upgrade card still offers it.
 */
final readonly class DashboardEarlierReleases
{
    private const int LIMIT = 5;

    /**
     * @return list<array{id: int, version: string, title: string|null, githubUrl: string|null}>
     */
    public static function toArray(bool $includeLatest): array
    {
        return array_values(Release::query()
            ->published()
            ->latest('published_at')
            ->latest('id')
            ->skip($includeLatest ? 0 : 1)
            ->take(self::LIMIT)
            ->get()
            ->map(fn (Release $release): array => [
                'id' => $release->id,
                'version' => $release->version,
                'title' => $release->title,
                'githubUrl' => $release->github_url,
            ])
            ->all());
    }
}
