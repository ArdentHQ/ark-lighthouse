<?php

declare(strict_types=1);

namespace App\Data;

use Carbon\CarbonImmutable;

readonly class MilestoneActivation
{
    public function __construct(
        public int $height,
        public CarbonImmutable $activatesAt,
    ) {}

    public static function estimate(int $height, BlockRate $blockRate): self
    {
        return new self($height, $blockRate->estimateTimeOfHeight($height));
    }

    /**
     * @return array{height: int, activatesAt: string}
     */
    public function toArray(): array
    {
        return [
            'height' => $this->height,
            'activatesAt' => $this->activatesAt->toIso8601String(),
        ];
    }
}
