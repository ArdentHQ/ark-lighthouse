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

    public static function current(): self
    {
        return new self(
            latestVersion: null,
            activeCount: Delegate::activeCount(),
            upgraded: 0,
            claimed: Delegate::query()->active()->claimed()->count(),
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
            'notUpgraded' => max(0, $this->activeCount - $this->upgraded),
            'claimed' => $this->claimed,
            'nextActivation' => $this->nextActivation,
        ];
    }
}
