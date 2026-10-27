<?php

declare(strict_types=1);

namespace App\Data;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

readonly class BlockRate
{
    /**
     * About a day of blocks at the 8 second Core block time. Measuring the
     * rate over a full day accounts for missed blocks.
     */
    private const int SAMPLE_BLOCKS = 10_800;

    private function __construct(
        public int $height,
        public CarbonImmutable $forgedAt,
        public float $secondsPerBlock,
    ) {}

    /**
     * The current chain height and the average block time over the past day,
     * or null when the network cannot be reached.
     */
    public static function current(): ?self
    {
        /** @var array{height: int, timestamp: int, seconds_per_block: float}|null $rate */
        $rate = Cache::remember('block-rate', now()->addMinutes(10), self::fetch(...));

        if ($rate === null) {
            return null;
        }

        return new self(
            height: $rate['height'],
            forgedAt: CarbonImmutable::createFromTimestampUTC($rate['timestamp']),
            secondsPerBlock: $rate['seconds_per_block'],
        );
    }

    public function estimateTimeOfHeight(int $height): CarbonImmutable
    {
        return $this->forgedAt->addSeconds((int) round(($height - $this->height) * $this->secondsPerBlock));
    }

    /**
     * @return array{height: int, timestamp: int, seconds_per_block: float}|null
     */
    private static function fetch(): ?array
    {
        try {
            /** @var int $height */
            $height = self::client()->get('blockchain')->json('data.block.height');
            /** @var int $timestamp */
            $timestamp = self::client()->get("blocks/{$height}")->json('data.timestamp.unix');
            /** @var int $sampleTimestamp */
            $sampleTimestamp = self::client()->get('blocks/'.($height - self::SAMPLE_BLOCKS))->json('data.timestamp.unix');
        } catch (ConnectionException|RequestException) {
            return null;
        }

        return [
            'height' => $height,
            'timestamp' => $timestamp,
            'seconds_per_block' => ($timestamp - $sampleTimestamp) / self::SAMPLE_BLOCKS,
        ];
    }

    private static function client(): PendingRequest
    {
        return Http::baseUrl(config()->string('services.ark.api_url'))
            ->acceptJson()
            ->timeout(10)
            ->throw();
    }
}
