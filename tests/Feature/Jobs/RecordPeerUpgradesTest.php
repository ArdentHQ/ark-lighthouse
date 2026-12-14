<?php

declare(strict_types=1);

use App\Jobs\RecordPeerUpgrades;
use App\Models\Peer;
use App\Models\PeerObservation;
use App\Models\PeerUpgradeDay;
use App\Models\Release;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 9, 5)->setTime(10, 5));
});

it('should count the peers running the latest published release', function () {
    $release = Release::factory()->published()->create(['version' => '3.6.2']);
    Peer::factory()->count(3)->create(['version' => '3.6.2']);
    Peer::factory()->create(['version' => '3.5.0']);

    RecordPeerUpgrades::dispatchSync();

    expect(PeerObservation::query()->sole())
        ->release_id->toBe($release->id)
        ->peers->toBe(4)
        ->upgraded->toBe(3);
});

it('should not count peers while no release is published or no peer is known', function (bool $hasRelease, int $peers) {
    if ($hasRelease) {
        Release::factory()->published()->create();
    }

    Peer::factory()->count($peers)->create();

    RecordPeerUpgrades::dispatchSync();

    expect(PeerObservation::query()->count())->toBe(0);
})->with([
    'no published release' => [false, 2],
    'no peers' => [true, 0],
]);

it('should store the average of the counts of every finished day', function () {
    $release = Release::factory()->published()->create();
    $observedAt = fn (string $createdAt, int $upgraded, int $peers = 100) => PeerObservation::factory()
        ->for($release)
        ->create(['peers' => $peers, 'upgraded' => $upgraded, 'created_at' => $createdAt]);

    $observedAt('2026-09-03 00:05:00', 50);
    $observedAt('2026-09-03 23:05:00', 15, peers: 50);
    $observedAt('2026-09-04 12:05:00', 70);
    $today = $observedAt('2026-09-05 09:05:00', 90);

    RecordPeerUpgrades::dispatchSync();

    expect($release->peerUpgradeDays()->orderBy('date')->get()->map(fn (PeerUpgradeDay $day): array => [
        $day->date->toDateString(),
        $day->percentage,
    ])->all())->toBe([
        ['2026-09-03', 40.0],
        ['2026-09-04', 70.0],
    ])->and(PeerObservation::query()->pluck('id')->all())->toBe([$today->id]);
});

it('should run every hour after the peers are synced', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn (Event $event): bool => $event->description === RecordPeerUpgrades::class);

    expect($event?->expression)->toBe('5 * * * *');
});
