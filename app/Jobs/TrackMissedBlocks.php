<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Data\NetworkConfiguration;
use App\Models\Delegate;
use App\Notifications\CenterNotification;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use UnexpectedValueException;

class TrackMissedBlocks implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public const string LAST_ROUND_CACHE_KEY = 'missed-blocks.last-round';

    /**
     * Rounds older than this are skipped after downtime, since a late alert
     * about a long recovered node is noise.
     */
    private const int MAX_ROUNDS_PER_RUN = 10;

    public int $uniqueFor = 300;

    /**
     * Compare the delegates of every round completed since the last run with
     * the delegates that forged its blocks. Every delegate forges once a
     * round, so one that forged none missed its block.
     *
     * Only the first missed block of a streak is announced, and the owners
     * hear again once the delegate forges.
     */
    public function handle(): void
    {
        $activeCount = Delegate::activeCount();

        if ($activeCount === 0) {
            return;
        }

        /** @var array<array-key, mixed>|null $lastBlock */
        $lastBlock = $this->client()->get('blocks/last')->json('data');
        $height = NetworkConfiguration::blockHeight(is_array($lastBlock) ? $lastBlock : []);

        if ($height === null) {
            throw new UnexpectedValueException('The node reports no last block height.');
        }

        $lastCompletedRound = intdiv($height, $activeCount);
        $lastTrackedRound = (int) Cache::get(self::LAST_ROUND_CACHE_KEY, $lastCompletedRound - 1);

        for ($round = max($lastTrackedRound + 1, $lastCompletedRound - self::MAX_ROUNDS_PER_RUN + 1); $round <= $lastCompletedRound; $round++) {
            $this->trackRound($round, $activeCount);

            Cache::forever(self::LAST_ROUND_CACHE_KEY, $round);
        }
    }

    private function trackRound(int $round, int $activeCount): void
    {
        $firstHeight = ($round - 1) * $activeCount + 1;
        $forgers = $this->forgers($firstHeight, $round * $activeCount);

        Delegate::query()
            ->whereIn('public_key', $this->roundDelegates($round))
            ->each(function (Delegate $delegate) use ($forgers, $firstHeight): void {
                if (isset($forgers[$delegate->public_key])) {
                    $this->recordForged($delegate);

                    return;
                }

                if ($delegate->missed_blocks === 0) {
                    $this->notifyOwners($delegate, CenterNotification::missedBlock($delegate, $firstHeight));
                }

                $delegate->increment('missed_blocks');
            });
    }

    private function recordForged(Delegate $delegate): void
    {
        if ($delegate->missed_blocks === 0) {
            return;
        }

        $this->notifyOwners($delegate, CenterNotification::forgingResumed($delegate, $delegate->missed_blocks));

        $delegate->forceFill(['missed_blocks' => 0])->save();
    }

    private function notifyOwners(Delegate $delegate, CenterNotification $notification): void
    {
        Notification::send($delegate->users()->receivingNotificationsOf($notification->kind)->get(), $notification);
    }

    /**
     * The public keys of the delegates forging the round.
     *
     * @return list<string>
     */
    private function roundDelegates(int $round): array
    {
        /** @var list<array{publicKey: string}> $delegates */
        $delegates = $this->client()->get("rounds/{$round}/".NetworkConfiguration::validatorsEndpoint())->json('data');

        return array_column($delegates, 'publicKey');
    }

    /**
     * The public keys of the delegates that forged a block between the
     * heights, as keys for quick lookup.
     *
     * @return array<string, true>
     */
    private function forgers(int $fromHeight, int $toHeight): array
    {
        /** @var list<array<array-key, mixed>> $blocks */
        $blocks = $this->client()->get('blocks', [
            'height.from' => $fromHeight,
            'height.to' => $toHeight,
            'limit' => 100,
        ])->json('data');

        return array_fill_keys(array_filter(array_map(NetworkConfiguration::blockGenerator(...), $blocks)), true);
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl(config()->string('services.ark.api_url'))
            ->acceptJson()
            ->timeout(10)
            ->retry(3, 1000);
    }
}
