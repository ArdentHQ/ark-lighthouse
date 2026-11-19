<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Release;
use App\Models\User;

/**
 * The published releases shown on the user dashboard, most recent first. The
 * latest one is left out while the upgrade card still offers it, and only it
 * has confirmations the user can edit.
 */
final readonly class DashboardEarlierReleases
{
    private const int LIMIT = 5;

    /**
     * @return list<array{id: int, version: string, title: string|null, githubUrl: string|null, updateStatus: ReleaseUpdateStatus|null}>
     */
    public static function toArray(bool $includeLatest, User $user): array
    {
        return array_values(Release::query()
            ->published()
            ->latest('published_at')
            ->latest('id')
            ->skip($includeLatest ? 0 : 1)
            ->take(self::LIMIT)
            ->get()
            ->map(fn (Release $release, int $index): array => [
                'id' => $release->id,
                'version' => $release->version,
                'title' => $release->title,
                'githubUrl' => $release->github_url,
                'updateStatus' => $includeLatest && $index === 0 ? ReleaseUpdateStatus::forUser($user, $release) : null,
            ])
            ->all());
    }
}
