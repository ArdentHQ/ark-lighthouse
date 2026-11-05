<?php

declare(strict_types=1);

use App\Data\BlockRate;
use Illuminate\Queue\Events\Looping;
use Illuminate\Support\Facades\Http;

it('should estimate when a height is reached from the blocks forged in the past day', function () {
    Http::preventStrayRequests();
    fakeBlockRate(height: 30_000_000, forgedAt: 1_800_000_000, secondsPerBlock: 10.0);

    $blockRate = BlockRate::current();

    expect($blockRate)
        ->height->toBe(30_000_000)
        ->secondsPerBlock->toBe(10.0)
        ->and($blockRate->timeOfHeight(30_000_360)->timestamp)->toBe(1_800_003_600);
});

it('should estimate the rate on a network that counts block time in milliseconds', function () {
    Http::preventStrayRequests();
    Http::fake([
        'api.ark.io/api/blocks/last' => Http::response(['data' => ['number' => 24_000_000, 'timestamp' => '1800000000000']]),
        'api.ark.io/api/blocks?limit=1&timestamp.from=1799913600000' => Http::response(['meta' => ['totalCount' => 8640]]),
    ]);

    $blockRate = BlockRate::current();

    expect($blockRate)
        ->height->toBe(24_000_000)
        ->secondsPerBlock->toBe(10.0)
        ->and($blockRate->timeOfHeight(24_000_360)->timestamp)->toBe(1_800_003_600);
});

it('should return the time a reached height was forged', function () {
    Http::preventStrayRequests();
    fakeBlockRate(height: 30_000_000, forgedAt: 1_800_000_000);
    fakeForgedBlock(height: 29_000_000, forgedAt: 1_791_000_123);

    expect(BlockRate::current()->timeOfHeight(29_000_000)->timestamp)->toBe(1_791_000_123);
});

it('should fall back to the estimate when a reached block cannot be fetched', function () {
    Http::preventStrayRequests();
    fakeBlockRate(height: 30_000_000, forgedAt: 1_800_000_000, secondsPerBlock: 8.0);
    Http::fake(['api.ark.io/api/blocks/29999900' => Http::response(status: 500)]);

    expect(BlockRate::current()->timeOfHeight(29_999_900)->timestamp)->toBe(1_799_999_200);
});

it('should return nothing when no blocks were forged in the past day', function () {
    Http::preventStrayRequests();
    Http::fake([
        'api.ark.io/api/blocks/last' => Http::response(['data' => ['height' => 30_000_000, 'timestamp' => ['epoch' => 300_000_000, 'unix' => 1_790_101_200]]]),
        'api.ark.io/api/blocks?*' => Http::response(['meta' => ['totalCount' => 0]]),
    ]);

    expect(BlockRate::current())->toBeNull();
});

it('should return nothing when the last block has no height or timestamp', function () {
    Http::preventStrayRequests();
    Http::fake(['api.ark.io/api/blocks/last' => Http::response(['data' => []])]);

    expect(BlockRate::current())->toBeNull();

    Http::assertSentCount(1);
});

it('should return nothing when the network cannot be reached', function () {
    Http::preventStrayRequests();
    Http::fake(['api.ark.io/*' => Http::response(status: 500)]);

    expect(BlockRate::current())->toBeNull();
});

it('should fetch the block rate once while it is cached', function () {
    Http::preventStrayRequests();
    fakeBlockRate();

    BlockRate::current();
    BlockRate::current();

    Http::assertSentCount(2);
});

it('should fetch a reached block once', function () {
    Http::preventStrayRequests();
    fakeBlockRate();
    fakeForgedBlock(height: 29_000_000, forgedAt: 1_791_000_123);
    $blockRate = BlockRate::current();

    $blockRate->timeOfHeight(29_000_000);
    $blockRate->timeOfHeight(29_000_000);

    Http::assertSentCount(3);
});

it('should not retry a failed lookup within the same request', function () {
    Http::preventStrayRequests();
    Http::fake(['api.ark.io/*' => Http::response(status: 500)]);

    BlockRate::current();
    BlockRate::current();

    Http::assertSentCount(1);
});

it('should retry a failed lookup in the next queued job', function () {
    Http::preventStrayRequests();
    Http::fake(['api.ark.io/*' => Http::response(status: 500)]);

    BlockRate::current();
    event(new Looping('redis', 'default'));
    BlockRate::current();

    Http::assertSentCount(2);
});
