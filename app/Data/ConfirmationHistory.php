<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Delegate;
use App\Models\DelegateUpgrade;
use App\Models\Release;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;
use JsonSerializable;

readonly class ConfirmationHistory implements JsonSerializable
{
    /**
     * @param  Collection<int, CarbonImmutable>  $confirmedAt
     */
    private function __construct(
        private string $version,
        private CarbonImmutable $publishedOn,
        private CarbonImmutable $today,
        private Collection $confirmedAt,
        private bool $allConfirmed,
        private ?string $estimatedActivation,
    ) {}

    /**
     * Collect when each active delegate confirmed upgrading to the release.
     */
    public static function current(Release $release): self
    {
        $activeTotal = Delegate::activeCount();
        $confirmedAt = DelegateUpgrade::query()
            ->whereBelongsTo($release)
            ->whereIn('delegate_id', Delegate::query()->active()->select('id'))
            ->pluck('created_at')
            ->map(fn (mixed $createdAt): CarbonImmutable => CarbonImmutable::parse($createdAt))
            ->sort()
            ->values();

        $today = CarbonImmutable::today();

        return new self(
            version: $release->version,
            publishedOn: $release->published_at?->toImmutable()->startOfDay() ?? $today,
            today: $today,
            confirmedAt: $confirmedAt,
            allConfirmed: $activeTotal > 0 && $confirmedAt->count() >= $activeTotal,
            estimatedActivation: self::estimateActivation($release)?->toIso8601String(),
        );
    }

    /**
     * Estimate when the release's next linked milestone activates. The chain
     * is only asked for its block rate when such a milestone exists.
     */
    private static function estimateActivation(Release $release): ?CarbonImmutable
    {
        $heights = $release->milestones()->pluck('height');

        if ($heights->isEmpty()) {
            return null;
        }

        $blockRate = BlockRate::current();

        if ($blockRate === null) {
            return null;
        }

        $nextHeight = $heights->filter(fn (int $height): bool => $height > $blockRate->height)->min();

        return $nextHeight === null ? null : $blockRate->estimateTimeOfHeight($nextHeight);
    }

    /**
     * @return array{
     *     version: string,
     *     today: string,
     *     days: list<array{date: string, confirmed: int}>,
     *     estimatedActivation: string|null,
     * }
     */
    public function jsonSerialize(): array
    {
        return [
            'version' => $this->version,
            'today' => $this->today->toDateString(),
            'days' => $this->cumulativeDays(),
            'estimatedActivation' => $this->estimatedActivation,
        ];
    }

    /**
     * The running total of confirmations at the end of each day, from the day
     * the release was published until today, or until the day the whole
     * active set had confirmed.
     *
     * @return list<array{date: string, confirmed: int}>
     */
    private function cumulativeDays(): array
    {
        $lastDay = $this->allConfirmed
            ? $this->confirmedAt->last()?->startOfDay() ?? $this->today
            : $this->today;

        $days = [];

        foreach (CarbonPeriod::create($this->publishedOn, $lastDay->max($this->publishedOn)) as $day) {
            $endOfDay = $day->toImmutable()->endOfDay();

            $days[] = [
                'date' => $day->toDateString(),
                'confirmed' => $this->confirmedAt->filter(fn (CarbonImmutable $confirmedAt): bool => $confirmedAt->lte($endOfDay))->count(),
            ];
        }

        return $days;
    }
}
