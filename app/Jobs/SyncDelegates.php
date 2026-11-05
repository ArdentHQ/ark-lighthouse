<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Actions\Delegates\UnclaimResignedDelegates;
use App\Models\Delegate;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class SyncDelegates implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    private const int PAGE_LIMIT = 100;

    /**
     * The number of seconds after which the job's unique lock will be released.
     */
    public int $uniqueFor = 3600;

    /**
     * Fetch every registered delegate and the active delegate count from the
     * network and store them locally.
     *
     * All pages are fetched before anything is written so a failed request
     * leaves the existing delegates untouched. Results are keyed by address
     * because ranks can shift between page requests, returning a delegate on
     * more than one page, which a single upsert statement cannot handle.
     * Delegates that resigned since the last sync are then removed from the
     * accounts that claimed them.
     */
    public function handle(UnclaimResignedDelegates $unclaimResignedDelegates): void
    {
        /** @var int $activeCount */
        $activeCount = $this->client()->get('node/configuration')->json('data.constants.activeDelegates');

        $delegates = [];
        $page = 1;

        do {
            $response = $this->client()->get('delegates', [
                'page' => $page,
                'limit' => self::PAGE_LIMIT,
            ]);

            /** @var list<array{username?: string|null, address: string, publicKey: string, rank?: int, isResigned: bool}> $data */
            $data = $response->json('data');

            foreach ($data as $delegate) {
                $delegates[$delegate['address']] = [
                    'username' => filled($delegate['username'] ?? null) ? $delegate['username'] : null,
                    'address' => $delegate['address'],
                    'public_key' => $delegate['publicKey'],
                    'rank' => $delegate['rank'] ?? null,
                    'is_resigned' => $delegate['isResigned'],
                ];
            }

            $page++;
        } while ($response->json('meta.next') !== null);

        DB::transaction(function () use ($delegates): void {
            foreach (array_chunk(array_values($delegates), 500) as $chunk) {
                Delegate::upsert($chunk, ['address'], ['username', 'public_key', 'rank', 'is_resigned']);
            }
        });

        Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, $activeCount);

        $unclaimResignedDelegates->handle();
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl(config()->string('services.ark.api_url'))
            ->acceptJson()
            ->timeout(10)
            ->retry(3, 1000);
    }
}
