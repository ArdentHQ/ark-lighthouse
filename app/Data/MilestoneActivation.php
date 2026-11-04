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
     * The earliest milestone the chain hasn't reached yet, since delegates
     * have to upgrade before it. Falls back to the earliest one once every
     * milestone has passed.
     *
     * @param  list<int>  $heights
     */
    public static function earliestUpcoming(array $heights, ?BlockRate $blockRate = null): ?self
    {
        if ($heights === []) {
            return null;
        }

        $blockRate ??= BlockRate::current();

        if ($blockRate === null) {
            return null;
        }

        $height = $blockRate->heightAt(CarbonImmutable::now());
        $upcoming = array_filter($heights, fn (int $milestone): bool => $milestone > $height);

        return self::estimate(min($upcoming === [] ? $heights : $upcoming), $blockRate);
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
