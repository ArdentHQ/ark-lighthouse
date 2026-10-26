<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Delegate;
use JsonSerializable;

readonly class ReleaseStats implements JsonSerializable
{
    private function __construct(
        private ?string $latestVersion,
        private int $activeCount,
        private int $upgraded,
        private int $claimed,
        /** @var array{height: int, activatesAt: string}|null */
        private ?array $nextActivation,
    ) {}

    /**
     * Summarise how the active set is handling the latest release.
     * Releases, milestones, claims and upgrade confirmations are not
     * stored yet, so there is no latest release or next activation and
     * no active delegate counts as upgraded or claimed.
     */
    public static function current(): self
    {
        return new self(
            latestVersion: null,
            activeCount: Delegate::activeCount(),
            upgraded: 0,
            claimed: 0,
            nextActivation: null,
        );
    }

    /**
     * @return array{
     *     latestVersion: string|null,
     *     activeCount: int,
     *     upgraded: int,
     *     notUpgraded: int,
     *     claimed: int,
     *     nextActivation: array{height: int, activatesAt: string}|null,
     * }
     */
    public function jsonSerialize(): array
    {
        return [
            'latestVersion' => $this->latestVersion,
            'activeCount' => $this->activeCount,
            'upgraded' => $this->upgraded,
            'notUpgraded' => $this->activeCount - $this->upgraded,
            'claimed' => $this->claimed,
            'nextActivation' => $this->nextActivation,
        ];
    }
}
