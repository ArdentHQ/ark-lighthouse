<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Peer;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class SyncPeers implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    private const int PAGE_LIMIT = 100;

    /**
     * The number of seconds after which the job's unique lock will be released.
     */
    public int $uniqueFor = 900;

    /**
     * Combine the peer lists of every configured node and store them as the
     * network's current peers.
     *
     * A single node does not peer with everyone, so the lists are merged by
     * IP. A node that fails to respond is skipped; when none respond the
     * stored peers are left untouched and the last error is thrown.
     */
    public function handle(): void
    {
        $peers = [];
        $lastError = null;
        $hasResponse = false;

        foreach (config()->array('services.ark.peer_sources') as $source) {
            try {
                $peers = [...$peers, ...$this->fetchPeers((string) $source)];
                $hasResponse = true;
            } catch (ConnectionException|RequestException $exception) {
                report($exception);
                $lastError = $exception;
            }
        }

        if (! $hasResponse) {
            if ($lastError !== null) {
                throw $lastError;
            }

            return;
        }

        DB::transaction(function () use ($peers): void {
            Peer::query()->delete();

            foreach (array_chunk(array_values($peers), 500) as $chunk) {
                Peer::insert($chunk);
            }
        });
    }

    /**
     * Fetch every page of a node's peer list, keyed by IP.
     *
     * @return array<string, array{ip: string, port: int, version: string, created_at: string, updated_at: string}>
     */
    private function fetchPeers(string $source): array
    {
        $peers = [];
        $page = 1;
        $now = now()->toDateTimeString();

        do {
            $response = Http::baseUrl($source)
                ->acceptJson()
                ->timeout(10)
                ->retry(3, 1000)
                ->get('peers', [
                    'page' => $page,
                    'limit' => self::PAGE_LIMIT,
                ]);

            /** @var list<array{ip: string, port: int, version: string}> $data */
            $data = $response->json('data');

            foreach ($data as $peer) {
                $peers[$peer['ip']] = [
                    'ip' => $peer['ip'],
                    'port' => $peer['port'],
                    'version' => $peer['version'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            $page++;
        } while ($response->json('meta.next') !== null);

        return $peers;
    }
}
