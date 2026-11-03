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
        return new self($height, $blockRate->timeOfHeight($height));
    }

    /**
     * The activation of the lowest of the given heights, or null when there are
     * none or the block rate is unavailable.
     *
     * @param  list<int>  $heights
     */
    public static function nearest(array $heights): ?self
    {
        if ($heights === []) {
            return null;
        }

        $blockRate = BlockRate::current();

        if ($blockRate === null) {
            return null;
        }

        return self::estimate(min($heights), $blockRate);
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
