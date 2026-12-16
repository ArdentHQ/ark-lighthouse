<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Delegate;
use App\Models\Release;
use JsonSerializable;

readonly class ObservedVersions implements JsonSerializable
{
    private function __construct(
        private string $version,
        private int $observed,
        private int $confirmedNotObserved,
        private int $observedNotConfirmed,
        private int $observedOutdated,
        private int $versionUnavailable,
        private ?string $observedAt,
    ) {}

    /**
     * Compare the versions observed on-chain for the actively forging
     * delegates against their upgrade confirmations for the release. Every
     * active delegate falls in exactly one count, so they add up to the
     * active set.
     */
    public static function current(Release $release): self
    {
        $version = $release->version;

        return new self(
            version: $version,
            observed: Delegate::query()->active()->upgradedTo($release)->observedOn($version)->count(),
            confirmedNotObserved: Delegate::query()->active()->upgradedTo($release)->notObservedOn($version)->count(),
            observedNotConfirmed: Delegate::query()->active()->notUpgradedTo($release)->observedOn($version)->count(),
            observedOutdated: Delegate::query()->active()->notUpgradedTo($release)->observedNotOn($version)->count(),
            versionUnavailable: Delegate::query()->active()->notUpgradedTo($release)->versionUnobserved()->count(),
            observedAt: Delegate::versionsObservedAt()?->toIso8601String(),
        );
    }

    /**
     * @return array{
     *     version: string,
     *     observed: int,
     *     confirmedNotObserved: int,
     *     observedNotConfirmed: int,
     *     observedOutdated: int,
     *     versionUnavailable: int,
     *     observedAt: string|null,
     * }
     */
    public function jsonSerialize(): array
    {
        return [
            'version' => $this->version,
            'observed' => $this->observed,
            'confirmedNotObserved' => $this->confirmedNotObserved,
            'observedNotConfirmed' => $this->observedNotConfirmed,
            'observedOutdated' => $this->observedOutdated,
            'versionUnavailable' => $this->versionUnavailable,
            'observedAt' => $this->observedAt,
        ];
    }
}
