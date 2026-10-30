<?php

declare(strict_types=1);

use App\Data\BlockRate;
use Illuminate\Support\Facades\Http;

it('should estimate when a height is reached from the past day of blocks', function () {
    Http::preventStrayRequests();
    fakeBlockRate(height: 30_000_000, forgedAt: 1_800_000_000, secondsPerBlock: 10.0);

    $blockRate = BlockRate::current();

    expect($blockRate)
        ->height->toBe(30_000_000)
        ->secondsPerBlock->toBe(10.0)
        ->and($blockRate->estimateTimeOfHeight(30_000_360)->timestamp)->toBe(1_800_003_600);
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

it('should not retry a failed lookup within the same request', function () {
    Http::preventStrayRequests();
    Http::fake(['api.ark.io/*' => Http::response(status: 500)]);

    BlockRate::current();
    BlockRate::current();

    Http::assertSentCount(1);
});
