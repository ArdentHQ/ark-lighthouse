<?php

declare(strict_types=1);

use App\Data\BlockRate;
use App\Data\MilestoneActivation;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Http::preventStrayRequests();
    fakeBlockRate(height: 30_000_000, forgedAt: 1_800_000_000, secondsPerBlock: 8.0);
});

it('should estimate the activation of an upcoming milestone', function () {
    expect(MilestoneActivation::estimate(30_010_800, BlockRate::current())->toArray())->toBe([
        'height' => 30_010_800,
        'activatesAt' => '2027-01-16T08:00:00+00:00',
    ]);
});

it('should return the actual activation of a reached milestone', function () {
    fakeForgedBlock(height: 29_000_000, forgedAt: 1_791_000_123);

    expect(MilestoneActivation::estimate(29_000_000, BlockRate::current())->activatesAt->timestamp)->toBe(1_791_000_123);
});

it('should pick the earliest milestone the chain has not reached yet', function () {
    fakeForgedBlock(height: 29_000_000, forgedAt: 1_791_000_123);

    expect(MilestoneActivation::earliestUpcoming([30_021_600, 29_000_000, 30_010_800])?->height)->toBe(30_010_800);
});

it('should fall back to the earliest milestone once every milestone has passed', function () {
    fakeForgedBlock(height: 29_000_000, forgedAt: 1_791_000_123);
    fakeForgedBlock(height: 29_500_000, forgedAt: 1_795_000_000);

    expect(MilestoneActivation::earliestUpcoming([29_500_000, 29_000_000])?->height)->toBe(29_000_000);
});

it('should leave out milestones the chain has passed since the block rate was measured', function () {
    $blockRate = BlockRate::current();
    $this->travelTo(CarbonImmutable::createFromTimestampUTC(1_800_000_000 + 8 * 1_000));

    expect(MilestoneActivation::earliestUpcoming([30_000_500, 30_002_000], $blockRate)?->height)->toBe(30_002_000);
});

it('should not estimate an activation without milestones', function () {
    expect(MilestoneActivation::earliestUpcoming([]))->toBeNull();
});
