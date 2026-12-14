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
        private int $versionUnavailable,
        private ?string $observedAt,
    ) {}

    /**
     * Compare the versions observed on-chain for the actively forging
     * delegates against their upgrade confirmations for the release.
     */
    public static function current(Release $release): self
    {
        return new self(
            version: $release->version,
            observed: Delegate::query()->active()->observedOn($release->version)->count(),
            confirmedNotObserved: Delegate::query()->active()->upgradedTo($release)->observedNotOn($release->version)->count(),
            observedNotConfirmed: Delegate::query()->active()->observedOn($release->version)->notUpgradedTo($release)->count(),
            versionUnavailable: Delegate::query()->active()->versionUnobserved()->count(),
            observedAt: Delegate::versionsObservedAt()?->toIso8601String(),
        );
    }

    /**
     * @return array{
     *     version: string,
     *     observed: int,
     *     confirmedNotObserved: int,
     *     observedNotConfirmed: int,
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
            'versionUnavailable' => $this->versionUnavailable,
            'observedAt' => $this->observedAt,
        ];
    }
}
