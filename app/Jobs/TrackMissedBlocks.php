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
     * Only the first missed block of a streak is announced, so the owners
     * hear again only after the delegate forges.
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
        $roundDelegates = $this->roundDelegates($round);
        $missedHeights = $this->missedHeights($roundDelegates, $firstHeight, $round * $activeCount);

        Delegate::query()
            ->whereIn('public_key', $roundDelegates)
            ->each(function (Delegate $delegate) use ($missedHeights): void {
                $missedHeight = $missedHeights[$delegate->public_key] ?? null;

                if ($missedHeight === null) {
                    $delegate->forceFill(['missed_blocks' => 0])->save();

                    return;
                }

                if ($delegate->missed_blocks === 0) {
                    $this->notifyOwners($delegate, CenterNotification::missedBlock($delegate, $missedHeight));
                }

                $delegate->increment('missed_blocks');
            });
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
     * The height each delegate of the round that forged none of its blocks
     * missed, keyed by public key. The empty slots are handed out in turn, so
     * the height is only a guess when several delegates miss the same round,
     * and the first height of the round when no empty slot shows.
     *
     * @param  list<string>  $roundDelegates
     * @return array<string, int>
     */
    private function missedHeights(array $roundDelegates, int $firstHeight, int $lastHeight): array
    {
        /** @var list<array<array-key, mixed>> $blocks */
        $blocks = $this->client()->get('blocks', [
            'height.from' => $firstHeight - 1,
            'height.to' => $lastHeight,
            'limit' => 100,
        ])->json('data');

        usort($blocks, fn (array $first, array $second): int => NetworkConfiguration::blockHeight($first) <=> NetworkConfiguration::blockHeight($second));

        $roundBlocks = array_filter($blocks, fn (array $block): bool => NetworkConfiguration::blockHeight($block) >= $firstHeight);
        $missing = array_values(array_diff($roundDelegates, array_map(NetworkConfiguration::blockGenerator(...), $roundBlocks)));
        $heights = array_slice(self::heightsAfterEmptySlots($blocks), 0, count($missing));

        return array_combine($missing, array_pad($heights, count($missing), $firstHeight));
    }

    /**
     * The height of every block forged right after an empty slot, once for
     * each empty slot before it. A missed slot does not skip a height, so the
     * delegate due in it was due to forge that block. The shortest gap between
     * two blocks is taken as the block time.
     *
     * @param  list<array<array-key, mixed>>  $blocks  in ascending height
     * @return list<int>
     */
    private static function heightsAfterEmptySlots(array $blocks): array
    {
        $gaps = [];

        for ($index = 1; $index < count($blocks); $index++) {
            $gaps[(int) NetworkConfiguration::blockHeight($blocks[$index])] = (int) NetworkConfiguration::chainTimestamp($blocks[$index])
                - (int) NetworkConfiguration::chainTimestamp($blocks[$index - 1]);
        }

        $blockTime = min([...array_filter($gaps, fn (int $gap): bool => $gap > 0), PHP_INT_MAX]);
        $heights = [];

        foreach ($gaps as $height => $gap) {
            array_push($heights, ...array_fill(0, max(0, (int) round($gap / $blockTime) - 1), $height));
        }

        return $heights;
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl(config()->string('services.ark.api_url'))
            ->acceptJson()
            ->timeout(10)
            ->retry(3, 1000);
    }
}
