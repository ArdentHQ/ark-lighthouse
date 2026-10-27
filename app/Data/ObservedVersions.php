<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Release;
use JsonSerializable;

readonly class ObservedVersions implements JsonSerializable
{
    private function __construct(
        private ?string $version,
        private int $observed,
        private int $confirmedNotObserved,
        private int $observedNotConfirmed,
        private int $versionUnavailable,
    ) {}

    /**
     * Report how many delegates the on-chain heuristic saw on the latest version.
     *
     * The heuristic that derives versions from node logs is not built yet, so
     * the counts come from config.
     */
    public static function current(): self
    {
        return new self(
            version: Release::query()->published()->latest('published_at')->value('version'),
            observed: config()->integer('adoption.observed.on_latest_version'),
            confirmedNotObserved: config()->integer('adoption.observed.confirmed_not_observed'),
            observedNotConfirmed: config()->integer('adoption.observed.observed_not_confirmed'),
            versionUnavailable: config()->integer('adoption.observed.version_unavailable'),
        );
    }

    /**
     * @return array{
     *     version: string|null,
     *     observed: int,
     *     confirmedNotObserved: int,
     *     observedNotConfirmed: int,
     *     versionUnavailable: int,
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
        ];
    }
}
