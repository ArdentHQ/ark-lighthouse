<?php

declare(strict_types=1);

namespace App\Data;

use App\Mail\ReleasePublished;
use App\Models\Delegate;
use App\Models\Release;
use Illuminate\Support\Str;

readonly class ReleasePreview
{
    private const int SAMPLE_DELEGATES = 3;

    /**
     * @param  list<int>  $milestoneHeights
     */
    public function __construct(
        private Release $release,
        private array $milestoneHeights,
    ) {}

    /**
     * @return array{notes: string, changelog: string, activation: array{height: int, activatesAt: string}|null, isActivationUnavailable: bool, delegates: list<array{username: string, rank: int|null}>, email: string}
     */
    public function toArray(): array
    {
        $activation = $this->nearestActivation();

        /** The admin previewing has no delegates of their own, so the top of the active set stands in. */
        $delegates = Delegate::query()->active()->orderBy('rank')->limit(self::SAMPLE_DELEGATES)->get();

        return [
            'notes' => $this->markdown($this->release->notes ?? ''),
            'changelog' => $this->markdown($this->release->changelog ?? ''),
            'activation' => $activation?->toArray(),
            'isActivationUnavailable' => $this->milestoneHeights !== [] && $activation === null,
            'delegates' => array_values($delegates->map(fn (Delegate $delegate): array => [
                'username' => $delegate->username,
                'rank' => $delegate->rank,
            ])->all()),
            'email' => new ReleasePublished($this->release, $delegates, $activation, route('dashboard'))->render(),
        ];
    }

    private function nearestActivation(): ?MilestoneActivation
    {
        if ($this->milestoneHeights === []) {
            return null;
        }

        $blockRate = BlockRate::current();

        if ($blockRate === null) {
            return null;
        }

        return MilestoneActivation::estimate(min($this->milestoneHeights), $blockRate);
    }

    private function markdown(string $markdown): string
    {
        return Str::markdown($markdown, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }
}
