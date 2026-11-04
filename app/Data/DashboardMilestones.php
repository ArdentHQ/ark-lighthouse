<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Milestone;
use App\Models\Release;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * The milestones of published releases shown on the user dashboard: the
 * upcoming ones nearest first, then the reached ones most recent first.
 */
final readonly class DashboardMilestones
{
    private const int LIMIT = 5;

    /**
     * Without a block rate the chain height is unknown, so every milestone is
     * listed as upcoming with no activation time.
     *
     * @return list<array{height: int, version: string, title: string|null, summary: string, activatesAt: string|null, isReached: bool}>
     */
    public static function toArray(): array
    {
        $blockRate = BlockRate::current();
        $chainHeight = $blockRate === null ? 0 : $blockRate->height;

        $milestones = Milestone::query()
            ->whereHas('releases', self::publishedReleases(...))
            ->with(['releases' => self::publishedReleases(...)])
            ->orderBy('height')
            ->get();

        [$reached, $upcoming] = $milestones->partition(fn (Milestone $milestone): bool => $milestone->height <= $chainHeight);

        return array_values($upcoming->concat($reached->reverse())
            ->take(self::LIMIT)
            ->map(function (Milestone $milestone) use ($blockRate, $chainHeight): array {
                /** @var Release $release */
                $release = $milestone->releases->first();

                return [
                    'height' => $milestone->height,
                    'version' => $release->version,
                    'title' => $release->title,
                    'summary' => $release->summary(),
                    'activatesAt' => $blockRate?->timeOfHeight($milestone->height)->toIso8601String(),
                    'isReached' => $milestone->height <= $chainHeight,
                ];
            })
            ->all());
    }

    /**
     * @param  Builder<Release>|BelongsToMany<Release, Milestone>  $releases
     */
    private static function publishedReleases(Builder|BelongsToMany $releases): void
    {
        $releases->whereNotNull('releases.published_at');
    }
}
