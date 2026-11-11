<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Actions\Delegates\UnclaimResignedDelegates;
use App\Data\NetworkConfiguration;
use App\Models\Delegate;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use UnexpectedValueException;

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
     * The active set size and the validator list both come from the node, so
     * the network decides them rather than this application.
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
        /** @var array<array-key, mixed>|null $nodeConfiguration */
        $nodeConfiguration = $this->client()->get('node/configuration')->json('data');
        $activeCount = NetworkConfiguration::activeSetSize(is_array($nodeConfiguration) ? $nodeConfiguration : []);

        if ($activeCount === null) {
            throw new UnexpectedValueException('The node configuration reports no active delegate count.');
        }

        $delegates = [];
        $page = 1;

        do {
            $response = $this->client()->get(NetworkConfiguration::validatorsEndpoint(), [
                'page' => $page,
                'limit' => self::PAGE_LIMIT,
            ]);

            /** @var list<array<string, mixed>> $data */
            $data = $response->json('data');

            foreach ($data as $delegate) {
                $delegates[$delegate['address']] = [
                    'username' => NetworkConfiguration::name($delegate),
                    'address' => $delegate['address'],
                    'public_key' => $delegate['publicKey'],
                    'rank' => NetworkConfiguration::rank($delegate),
                    'is_resigned' => NetworkConfiguration::hasResigned($delegate),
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
