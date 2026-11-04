<?php

declare(strict_types=1);

namespace App\Data;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

readonly class BlockRate
{
    /**
     * Measuring the rate over the blocks actually forged in the past day
     * accounts for missed blocks.
     */
    private const int SAMPLE_SECONDS = 86_400;

    private function __construct(
        public int $height,
        public CarbonImmutable $forgedAt,
        public float $secondsPerBlock,
    ) {}

    /**
     * Memoized for the request as well, since a failed lookup isn't cached and
     * would otherwise be retried by every caller.
     */
    public static function current(): ?self
    {
        /** @var array{height: int, timestamp: int, seconds_per_block: float}|null $rate */
        $rate = once(fn (): mixed => Cache::remember('block-rate', now()->addMinutes(10), self::fetch(...)));

        if ($rate === null) {
            return null;
        }

        return new self(
            height: $rate['height'],
            forgedAt: CarbonImmutable::createFromTimestampUTC($rate['timestamp']),
            secondsPerBlock: $rate['seconds_per_block'],
        );
    }

    public function heightAt(CarbonImmutable $time): int
    {
        return $this->height + max(0, (int) floor($this->forgedAt->diffInSeconds($time) / $this->secondsPerBlock));
    }

    /**
     * The time the block at the given height was forged, or the estimated
     * time it will be forged when the chain has not reached it yet.
     */
    public function timeOfHeight(int $height): CarbonImmutable
    {
        if ($height <= $this->height) {
            $timestamp = self::forgedTimestamp($height);

            if ($timestamp !== null) {
                return CarbonImmutable::createFromTimestampUTC($timestamp);
            }
        }

        return $this->forgedAt->addSeconds((int) round(($height - $this->height) * $this->secondsPerBlock));
    }

    /**
     * @return array{height: int, timestamp: int, seconds_per_block: float}|null
     */
    private static function fetch(): ?array
    {
        try {
            $lastBlock = self::client()->get('blocks/last');
            /** @var int $height */
            $height = $lastBlock->json('data.height');
            /** @var int $timestamp */
            $timestamp = $lastBlock->json('data.timestamp.unix');
            /** @var int $epoch */
            $epoch = $lastBlock->json('data.timestamp.epoch');
            /** @var int $blocksForged */
            $blocksForged = self::client()->get('blocks', [
                'limit' => 1,
                'timestamp.from' => $epoch - self::SAMPLE_SECONDS,
            ])->json('meta.totalCount');
        } catch (ConnectionException|RequestException $exception) {
            Log::warning('Block rate lookup failed', ['error' => $exception->getMessage()]);

            return null;
        }

        if ($blocksForged < 1) {
            Log::warning('Block rate lookup found no blocks forged in the past day');

            return null;
        }

        return [
            'height' => $height,
            'timestamp' => $timestamp,
            'seconds_per_block' => self::SAMPLE_SECONDS / $blocksForged,
        ];
    }

    private static function forgedTimestamp(int $height): ?int
    {
        /** @var int|null */
        return Cache::rememberForever("block-forged-at.{$height}", function () use ($height): ?int {
            try {
                /** @var int */
                return self::client()->get("blocks/{$height}")->json('data.timestamp.unix');
            } catch (ConnectionException|RequestException $exception) {
                Log::warning('Block lookup failed', ['height' => $height, 'error' => $exception->getMessage()]);

                return null;
            }
        });
    }

    private static function client(): PendingRequest
    {
        return Http::baseUrl(config()->string('services.ark.api_url'))
            ->acceptJson()
            ->timeout(10)
            ->throw();
    }
}
