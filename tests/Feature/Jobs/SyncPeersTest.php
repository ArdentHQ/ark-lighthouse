<?php

declare(strict_types=1);

use App\Jobs\SyncPeers;
use App\Models\Peer;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

/**
 * @param  list<array{ip: string, port: int, version: string}>  $peers
 * @return array{meta: array{next: string|null}, data: list<array{ip: string, port: int, version: string}>}
 */
function peersPage(array $peers, ?string $next = null): array
{
    return [
        'meta' => ['next' => $next],
        'data' => $peers,
    ];
}

/**
 * @return array{ip: string, port: int, version: string}
 */
function apiPeer(string $ip, string $version = '3.6.2'): array
{
    return ['ip' => $ip, 'port' => 4001, 'version' => $version];
}

beforeEach(function () {
    config()->set('services.ark.peer_sources', ['https://node-a.test/api', 'https://node-b.test/api']);

    Sleep::fake();
    Http::preventStrayRequests();
});

it('should store the peers from every page of every node', function () {
    Http::fake([
        'https://node-a.test/api/peers?page=1&limit=100' => Http::response(peersPage(
            [apiPeer('10.0.0.1'), apiPeer('10.0.0.2')],
            next: '/peers?limit=100&page=2',
        )),
        'https://node-a.test/api/peers?page=2&limit=100' => Http::response(peersPage(
            [apiPeer('10.0.0.3', '3.5.0')],
        )),
        'https://node-b.test/api/peers?page=1&limit=100' => Http::response(peersPage(
            [apiPeer('10.0.0.4')],
        )),
    ]);

    SyncPeers::dispatchSync();

    expect(Peer::query()->orderBy('ip')->pluck('version', 'ip')->all())->toBe([
        '10.0.0.1' => '3.6.2',
        '10.0.0.2' => '3.6.2',
        '10.0.0.3' => '3.5.0',
        '10.0.0.4' => '3.6.2',
    ]);
});

it('should store a peer once when more than one node returns it', function () {
    Http::fake([
        'https://node-a.test/api/peers?page=1&limit=100' => Http::response(peersPage([apiPeer('10.0.0.1')])),
        'https://node-b.test/api/peers?page=1&limit=100' => Http::response(peersPage([apiPeer('10.0.0.1')])),
    ]);

    SyncPeers::dispatchSync();

    expect(Peer::query()->count())->toBe(1);
});

it('should remove peers that no node returns anymore', function () {
    $peer = Peer::factory()->create(['ip' => '10.0.0.9']);

    Http::fake([
        'https://node-a.test/api/peers?page=1&limit=100' => Http::response(peersPage([apiPeer('10.0.0.1')])),
        'https://node-b.test/api/peers?page=1&limit=100' => Http::response(peersPage([])),
    ]);

    SyncPeers::dispatchSync();

    $this->assertModelMissing($peer);
    expect(Peer::query()->pluck('ip')->all())->toBe(['10.0.0.1']);
});

it('should keep the peers of the nodes that respond when one node fails', function () {
    Http::fake([
        'https://node-a.test/api/peers?page=1&limit=100' => Http::response(status: 500),
        'https://node-b.test/api/peers?page=1&limit=100' => Http::response(peersPage([apiPeer('10.0.0.4')])),
    ]);

    SyncPeers::dispatchSync();

    expect(Peer::query()->pluck('ip')->all())->toBe(['10.0.0.4']);
});

it('should leave the stored peers untouched when every node fails', function () {
    $peer = Peer::factory()->create();

    Http::fake([
        'https://node-a.test/api/peers?page=1&limit=100' => Http::response(status: 500),
        'https://node-b.test/api/peers?page=1&limit=100' => Http::response(status: 500),
    ]);

    expect(fn () => SyncPeers::dispatchSync())->toThrow(RequestException::class);

    $this->assertModelExists($peer);
    expect(Peer::query()->count())->toBe(1);
});

it('should leave the stored peers untouched when no node is configured', function () {
    config()->set('services.ark.peer_sources', []);
    $peer = Peer::factory()->create();

    SyncPeers::dispatchSync();

    $this->assertModelExists($peer);
    expect(Peer::query()->count())->toBe(1);
});

it('should be scheduled to run every fifteen minutes', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn (Event $event): bool => $event->description === SyncPeers::class);

    expect($event?->expression)->toBe('*/15 * * * *');
});
