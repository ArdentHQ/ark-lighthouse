<?php

declare(strict_types=1);

namespace App\Actions\Releases;

use App\Data\BlockRate;
use App\Data\MilestoneActivation;
use App\Mail\ReleasePublished;
use App\Models\Delegate;
use App\Models\Release;
use Illuminate\Support\Str;

class BuildReleasePreview
{
    private const int SAMPLE_DELEGATES = 3;

    /**
     * Render how the release appears to delegates on the dashboard and in
     * the release email.
     *
     * @param  list<int>  $milestoneHeights
     * @return array{notes: string, changelog: string, activation: array{height: int, activatesAt: string}|null, isActivationUnavailable: bool, delegates: list<array{username: string, rank: int|null}>, email: string}
     */
    public function handle(Release $release, array $milestoneHeights): array
    {
        $activation = $this->nearestActivation($milestoneHeights);

        /** The admin previewing has no delegates of their own, so the top of the active set stands in. */
        $delegates = Delegate::query()->active()->orderBy('rank')->limit(self::SAMPLE_DELEGATES)->get();

        return [
            'notes' => $this->markdown($release->notes ?? ''),
            'changelog' => $this->markdown($release->changelog ?? ''),
            'activation' => $activation?->toArray(),
            'isActivationUnavailable' => $milestoneHeights !== [] && $activation === null,
            'delegates' => array_values($delegates->map(fn (Delegate $delegate): array => [
                'username' => $delegate->username,
                'rank' => $delegate->rank,
            ])->all()),
            'email' => new ReleasePublished($release, $delegates, $activation, route('dashboard'))->render(),
        ];
    }

    /**
     * @param  list<int>  $heights
     */
    private function nearestActivation(array $heights): ?MilestoneActivation
    {
        if ($heights === []) {
            return null;
        }

        $blockRate = BlockRate::current();

        if ($blockRate === null) {
            return null;
        }

        return MilestoneActivation::estimate(min($heights), $blockRate);
    }

    private function markdown(string $markdown): string
    {
        return Str::markdown($markdown, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }
}
