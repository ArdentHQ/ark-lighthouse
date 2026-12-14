<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Delegate;
use App\Models\DelegateUpgrade;
use App\Models\Peer;
use App\Models\PeerUpgradeDay;
use App\Models\Release;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;
use JsonSerializable;

readonly class ConfirmationHistory implements JsonSerializable
{
    /**
     * @param  Collection<int, CarbonImmutable>  $confirmedAt
     * @param  array<string, float>  $peersUpgraded
     */
    private function __construct(
        private string $version,
        private CarbonImmutable $publishedOn,
        private CarbonImmutable $today,
        private Collection $confirmedAt,
        private bool $allConfirmed,
        private array $peersUpgraded,
        private ?string $estimatedActivation,
    ) {}

    /**
     * Collect when each active delegate confirmed upgrading to the release,
     * and the share of network peers running it on each day.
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
            peersUpgraded: self::peersUpgraded($release, $today),
            estimatedActivation: self::estimateActivation($release)?->toIso8601String(),
        );
    }

    /**
     * The percentage of peers running the release on each day: the day's
     * average for finished days, and the current share for today.
     *
     * @return array<string, float>
     */
    private static function peersUpgraded(Release $release, CarbonImmutable $today): array
    {
        $percentages = $release->peerUpgradeDays()
            ->get()
            ->mapWithKeys(fn (PeerUpgradeDay $day): array => [$day->date->toDateString() => $day->percentage])
            ->all();

        $peers = Peer::query()->count();

        if ($peers > 0) {
            $percentages[$today->toDateString()] = Peer::query()->where('version', $release->version)->count() / $peers * 100;
        }

        return $percentages;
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

        return $nextHeight === null ? null : $blockRate->timeOfHeight($nextHeight);
    }

    /**
     * @return array{
     *     version: string,
     *     today: string,
     *     days: list<array{date: string, confirmed: int, peersUpgraded: float|null}>,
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
     * active set had confirmed, alongside that day's peer upgrade percentage.
     *
     * @return list<array{date: string, confirmed: int, peersUpgraded: float|null}>
     */
    private function cumulativeDays(): array
    {
        $lastDay = $this->allConfirmed
            ? $this->confirmedAt->last()?->startOfDay() ?? $this->today
            : $this->today;

        $days = [];

        foreach (CarbonPeriod::create($this->publishedOn, $lastDay->max($this->publishedOn)) as $day) {
            $endOfDay = $day->toImmutable()->endOfDay();

            $date = $day->toDateString();
            $peersUpgraded = $this->peersUpgraded[$date] ?? null;

            $days[] = [
                'date' => $date,
                'confirmed' => $this->confirmedAt->filter(fn (CarbonImmutable $confirmedAt): bool => $confirmedAt->lte($endOfDay))->count(),
                'peersUpgraded' => $peersUpgraded === null ? null : round($peersUpgraded, 1),
            ];
        }

        return $days;
    }
}
