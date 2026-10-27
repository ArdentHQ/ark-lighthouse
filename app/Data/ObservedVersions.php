<?php

declare(strict_types=1);

namespace App\Data;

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
     * the counts are fixed.
     */
    public static function current(): self
    {
        return new self(
            version: '3.6.2',
            observed: 34,
            confirmedNotObserved: 9,
            observedNotConfirmed: 2,
            versionUnavailable: 6,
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
