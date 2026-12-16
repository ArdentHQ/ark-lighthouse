<?php

declare(strict_types=1);

use App\Jobs\ObserveDelegateVersions;
use App\Models\Delegate;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;

/**
 * The lines an ARK Core relay logs when it receives a block from a peer and
 * then checks which delegate forged it.
 */
function relayLogBlock(string $timestamp, string $height, string $ip, Delegate $forger, string $transactions = '0 transactions'): string
{
    return implode("\n", [
        "[{$timestamp}] INFO: Received new block at height {$height} with {$transactions} from {$ip}",
        "[{$timestamp}] INFO: Previous block pinged blockchain 97 times",
        "[{$timestamp}] DEBUG: Delegate {$forger->username} ({$forger->public_key}) allowed to forge block {$height}",
    ]);
}

/**
 * @param  list<string>  $blocks
 */
function fakeRelayLog(array $blocks): void
{
    Storage::fake('local');
    Storage::disk(config()->string('services.ark.relay_log.disk'))->put(config()->string('services.ark.relay_log.path'), implode("\n", $blocks)."\n");
}

/**
 * @param  array<string, string>  $versionsByIp
 * @return array<string, PromiseInterface>
 */
function fakePeers(array $versionsByIp, ?string $apiUrl = null): array
{
    $apiUrl ??= config()->array('services.ark.peer_sources')[0];

    return [
        "{$apiUrl}/peers?page=1&limit=100" => Http::response([
            'meta' => ['next' => null],
            'data' => array_map(
                fn (string $ip, string $version): array => ['ip' => $ip, 'port' => 4001, 'version' => $version],
                array_keys($versionsByIp),
                $versionsByIp,
            ),
        ]),
    ];
}

it('should store the ip and peer version of delegates whose blocks came from a single ip', function () {
    $alpha = Delegate::factory()->create();
    $bravo = Delegate::factory()->create();
    fakeRelayLog([
        relayLogBlock('2026-08-25 22:00:00.596', '36,942,437', '95.216.18.147', $alpha),
        relayLogBlock('2026-08-25 22:00:08.914', '36,942,438', '95.179.136.183', $bravo, transactions: '1 transaction'),
        relayLogBlock('2026-08-25 22:00:16.914', '36,942,439', '95.216.18.147', $alpha),
    ]);
    Http::preventStrayRequests();
    Http::fake(fakePeers(['95.216.18.147' => '3.13.0', '95.179.136.183' => '3.12.1']));

    ObserveDelegateVersions::dispatchSync();

    expect($alpha->fresh())
        ->observed_ip->toBe('95.216.18.147')
        ->observed_version->toBe('3.13.0');
    expect($bravo->fresh())
        ->observed_ip->toBe('95.179.136.183')
        ->observed_version->toBe('3.12.1');
});

it('should record when the versions were last observed', function () {
    $this->freezeTime();
    $delegate = Delegate::factory()->create();
    fakeRelayLog([
        relayLogBlock('2026-08-25 22:00:00.596', '36,942,437', '95.216.18.147', $delegate),
    ]);
    Http::preventStrayRequests();
    Http::fake(fakePeers(['95.216.18.147' => '3.13.0']));

    ObserveDelegateVersions::dispatchSync();

    expect(Delegate::versionsObservedAt()?->toIso8601String())->toBe(now()->toIso8601String());
});

it('should not observe delegates whose blocks came from more than one ip', function () {
    $delegate = Delegate::factory()->create();
    fakeRelayLog([
        relayLogBlock('2026-08-25 22:00:00.596', '36,942,437', '95.216.18.147', $delegate),
        relayLogBlock('2026-08-25 22:00:08.914', '36,942,438', '95.179.136.183', $delegate),
    ]);
    Http::preventStrayRequests();
    Http::fake(fakePeers(['95.216.18.147' => '3.13.0', '95.179.136.183' => '3.13.0']));

    ObserveDelegateVersions::dispatchSync();

    expect($delegate->fresh())
        ->observed_ip->toBeNull()
        ->observed_version->toBeNull();
});

it('should store the ip without a version when the ip is not a known peer', function () {
    $delegate = Delegate::factory()->create();
    fakeRelayLog([
        relayLogBlock('2026-08-25 22:00:00.596', '36,942,437', '95.216.18.147', $delegate),
    ]);
    Http::preventStrayRequests();
    Http::fake(fakePeers(['78.46.171.77' => '3.13.0']));

    ObserveDelegateVersions::dispatchSync();

    expect($delegate->fresh())
        ->observed_ip->toBe('95.216.18.147')
        ->observed_version->toBeNull();
});

it('should only consider blocks received in the 24 hours before the last block in the log', function () {
    $delegate = Delegate::factory()->create();
    fakeRelayLog([
        relayLogBlock('2026-08-24 21:59:59.999', '36,931,637', '78.46.171.77', $delegate),
        relayLogBlock('2026-08-24 22:00:00.000', '36,931,638', '95.216.18.147', $delegate),
        relayLogBlock('2026-08-25 22:00:00.000', '36,942,437', '95.216.18.147', $delegate),
    ]);
    Http::preventStrayRequests();
    Http::fake(fakePeers(['95.216.18.147' => '3.13.0']));

    ObserveDelegateVersions::dispatchSync();

    expect($delegate->fresh()->observed_ip)->toBe('95.216.18.147');
});

it('should ignore blocks whose forger is not in the log', function () {
    $delegate = Delegate::factory()->create();
    fakeRelayLog([
        '[2026-08-25 22:00:00.596] INFO: Received new block at height 36,942,437 with 0 transactions from 78.46.171.77',
        relayLogBlock('2026-08-25 22:00:08.914', '36,942,438', '95.216.18.147', $delegate),
    ]);
    Http::preventStrayRequests();
    Http::fake(fakePeers(['95.216.18.147' => '3.13.0']));

    ObserveDelegateVersions::dispatchSync();

    expect($delegate->fresh()->observed_ip)->toBe('95.216.18.147');
});

it('should clear earlier observations of delegates that are no longer observed', function () {
    $observed = Delegate::factory()->create();
    $unobserved = Delegate::factory()->create(['observed_ip' => '78.46.171.77', 'observed_version' => '3.12.1']);
    fakeRelayLog([
        relayLogBlock('2026-08-25 22:00:00.596', '36,942,437', '95.216.18.147', $observed),
    ]);
    Http::preventStrayRequests();
    Http::fake(fakePeers(['95.216.18.147' => '3.13.0', '78.46.171.77' => '3.13.0']));

    ObserveDelegateVersions::dispatchSync();

    expect($unobserved->fresh())
        ->observed_ip->toBeNull()
        ->observed_version->toBeNull();
});

it('should combine the peers of every configured node across all pages', function () {
    $secondSource = 'https://node.example.com/api';
    config(['services.ark.peer_sources' => [nodeUrl(), $secondSource]]);
    $alpha = Delegate::factory()->create();
    $bravo = Delegate::factory()->create();
    $charlie = Delegate::factory()->create();
    fakeRelayLog([
        relayLogBlock('2026-08-25 22:00:00.596', '36,942,437', '95.216.18.147', $alpha),
        relayLogBlock('2026-08-25 22:00:08.914', '36,942,438', '95.179.136.183', $bravo),
        relayLogBlock('2026-08-25 22:00:16.914', '36,942,439', '78.46.171.77', $charlie),
    ]);
    Http::preventStrayRequests();
    Http::fake([
        nodeUrl('peers?page=1&limit=100') => Http::response([
            'meta' => ['next' => '/peers?limit=100&page=2'],
            'data' => [['ip' => '95.216.18.147', 'version' => '3.13.0']],
        ]),
        nodeUrl('peers?page=2&limit=100') => Http::response([
            'meta' => ['next' => null],
            'data' => [['ip' => '95.179.136.183', 'version' => '3.12.1']],
        ]),
        ...fakePeers(['78.46.171.77' => '3.13.0'], apiUrl: $secondSource),
    ]);

    ObserveDelegateVersions::dispatchSync();

    expect($alpha->fresh()->observed_version)->toBe('3.13.0');
    expect($bravo->fresh()->observed_version)->toBe('3.12.1');
    expect($charlie->fresh()->observed_version)->toBe('3.13.0');
});

it('should leave existing observations untouched when the peers fail to load', function () {
    $delegate = Delegate::factory()->create(['observed_ip' => '78.46.171.77', 'observed_version' => '3.12.1']);
    fakeRelayLog([
        relayLogBlock('2026-08-25 22:00:00.596', '36,942,437', '95.216.18.147', $delegate),
    ]);
    Sleep::fake();
    Http::preventStrayRequests();
    Http::fake([
        nodeUrl('peers?page=1&limit=100') => Http::response(status: 500),
    ]);

    expect(fn () => ObserveDelegateVersions::dispatchSync())->toThrow(RequestException::class);

    expect($delegate->fresh())
        ->observed_ip->toBe('78.46.171.77')
        ->observed_version->toBe('3.12.1');
    expect(Delegate::versionsObservedAt())->toBeNull();
});

it('should leave existing observations untouched when the relay log has no received blocks', function () {
    $delegate = Delegate::factory()->create(['observed_ip' => '78.46.171.77', 'observed_version' => '3.12.1']);
    fakeRelayLog(['[2026-08-25 22:00:00.597] INFO: Broadcasting block 36,942,437 to 89 peers']);
    Http::preventStrayRequests();

    expect(fn () => ObserveDelegateVersions::dispatchSync())
        ->toThrow(UnexpectedValueException::class, 'The relay log contains no received blocks.');

    expect($delegate->fresh()->observed_version)->toBe('3.12.1');
});

it('should fail when the relay log cannot be read', function () {
    Storage::fake('local');
    Http::preventStrayRequests();

    expect(fn () => ObserveDelegateVersions::dispatchSync())
        ->toThrow(UnexpectedValueException::class, 'The relay log could not be read.');
});

it('should be scheduled to run every 4 hours', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn (Event $event): bool => $event->description === ObserveDelegateVersions::class);

    expect($event?->expression)->toBe('0 */4 * * *');
});
