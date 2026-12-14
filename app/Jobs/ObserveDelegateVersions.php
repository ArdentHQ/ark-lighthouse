<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Delegate;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use UnexpectedValueException;

class ObserveDelegateVersions implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    private const int PEERS_PAGE_LIMIT = 100;

    private const string TIMESTAMP_FORMAT = 'Y-m-d H:i:s.v';

    private const string BLOCK_RECEIVED_PATTERN = '/^\[(?<timestamp>[^\]]+)\] INFO: Received new block at height (?<height>[\d,]+) with \d+ transactions? from (?<ip>\S+)$/';

    private const string BLOCK_FORGER_PATTERN = '/^\[[^\]]+\] DEBUG: Delegate \S+ \((?<publicKey>[0-9a-f]{66})\) allowed to forge block (?<height>[\d,]+)$/';

    public int $uniqueFor = 3600;

    /**
     * Estimate which version of Core each delegate runs by pairing the IP that
     * relayed its blocks to our relay with the version that IP reports as a
     * peer.
     *
     * Delegates whose blocks arrived from more than one IP run behind a proxy,
     * so their IP cannot be pinpointed and they are left without a version.
     * Everything is fetched before anything is written so a failure leaves the
     * existing observations untouched.
     */
    public function handle(): void
    {
        $delegateIps = $this->delegateIps();
        $peerVersions = $this->peerVersions();

        DB::transaction(function () use ($delegateIps, $peerVersions): void {
            Delegate::query()->update(['observed_ip' => null, 'observed_version' => null]);

            foreach ($delegateIps as $publicKey => $ip) {
                Delegate::query()->where('public_key', $publicKey)->update([
                    'observed_ip' => $ip,
                    'observed_version' => $peerVersions[$ip] ?? null,
                ]);
            }
        });

        Cache::forever(Delegate::VERSIONS_OBSERVED_AT_CACHE_KEY, now()->toIso8601String());
    }

    /**
     * Map the public key of every delegate that forged in the last 24 hours of
     * the relay log to the single IP its blocks were received from.
     *
     * The window ends at the last block in the log rather than now, so the
     * relay's timezone does not matter.
     *
     * @return array<string, string>
     */
    private function delegateIps(): array
    {
        $receivedBlocks = [];
        $forgers = [];

        foreach ($this->relayLogLines() as $line) {
            if (preg_match(self::BLOCK_RECEIVED_PATTERN, $line, $match) === 1) {
                $receivedBlocks[$this->height($match['height'])] = [
                    'receivedAt' => CarbonImmutable::createFromFormat(self::TIMESTAMP_FORMAT, $match['timestamp']),
                    'ip' => $match['ip'],
                ];
            } elseif (preg_match(self::BLOCK_FORGER_PATTERN, $line, $match) === 1) {
                $forgers[$this->height($match['height'])] = $match['publicKey'];
            }
        }

        if ($receivedBlocks === []) {
            throw new UnexpectedValueException('The relay log contains no received blocks.');
        }

        $windowStart = max(array_column($receivedBlocks, 'receivedAt'))->subDay();

        /** @var array<string, array<string, true>> $ipsByDelegate */
        $ipsByDelegate = [];

        foreach ($receivedBlocks as $height => $block) {
            if (isset($forgers[$height]) && $block['receivedAt']->gte($windowStart)) {
                $ipsByDelegate[$forgers[$height]][$block['ip']] = true;
            }
        }

        return array_map(
            fn (array $ips): string => array_key_first($ips),
            array_filter($ipsByDelegate, fn (array $ips): bool => count($ips) === 1),
        );
    }

    /**
     * @return iterable<int, string>
     */
    private function relayLogLines(): iterable
    {
        $stream = Storage::disk(config()->string('services.ark.relay_log.disk'))
            ->readStream(config()->string('services.ark.relay_log.path'));

        if ($stream === null) {
            throw new UnexpectedValueException('The relay log could not be read.');
        }

        try {
            while (($line = fgets($stream)) !== false) {
                yield rtrim($line, "\r\n");
            }
        } finally {
            fclose($stream);
        }
    }

    private function height(string $formattedHeight): int
    {
        return (int) str_replace(',', '', $formattedHeight);
    }

    /**
     * Map every peer IP to the Core version it runs. A single node rarely
     * peers with the whole network, so the peer lists of several nodes are
     * combined.
     *
     * @return array<string, string>
     */
    private function peerVersions(): array
    {
        $versions = [];

        /** @var list<string> $apiUrls */
        $apiUrls = config()->array('services.ark.peer_sources');

        foreach ($apiUrls as $apiUrl) {
            $page = 1;

            do {
                $response = Http::baseUrl($apiUrl)
                    ->acceptJson()
                    ->timeout(10)
                    ->retry(3, 1000)
                    ->get('peers', [
                        'page' => $page,
                        'limit' => self::PEERS_PAGE_LIMIT,
                    ]);

                /** @var list<array{ip: string, version: string}> $peers */
                $peers = $response->json('data');

                foreach ($peers as $peer) {
                    $versions[$peer['ip']] = $peer['version'];
                }

                $page++;
            } while ($response->json('meta.next') !== null);
        }

        return $versions;
    }
}
