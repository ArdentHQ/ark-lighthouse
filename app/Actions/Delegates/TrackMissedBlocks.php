<?php

declare(strict_types=1);

namespace App\Actions\Delegates;

use App\Mail\MissedBlock;
use App\Models\Delegate;
use App\Models\User;
use App\Notifications\CenterNotification;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

/**
 * Follow the blocks each delegate misses in a row, so its owners hear about
 * the first block missed and again once the delegate forges, rather than
 * about every block missed in between.
 */
class TrackMissedBlocks
{
    /**
     * Count a block the delegate missed and let its owners know when it is
     * the first one in a row. A block no newer than the latest one counted is
     * a late or repeated delivery and is ignored, as is an unknown delegate.
     */
    public function missed(string $publicKey, int $height): void
    {
        $delegate = Delegate::query()->where('public_key', $publicKey)->first();

        if ($delegate === null || $height <= ($delegate->missed_block_height ?? 0)) {
            return;
        }

        if ($delegate->missed_blocks === 0) {
            $this->notifyOwners($delegate, CenterNotification::missedBlock($delegate, $height));
            $this->emailOwners($delegate, $height);
        }

        $delegate->forceFill([
            'missed_blocks' => $delegate->missed_blocks + 1,
            'missed_block_height' => $height,
        ])->save();
    }

    /**
     * Let the owners of every delegate of a new round that forged after the
     * latest block it missed know it is forging again. The height of that
     * block is kept, so a late delivery of it cannot start a new run.
     *
     * @param  array<string, int|null>  $lastForgedHeights  The height of the last block each delegate of the round forged, keyed by address.
     */
    public function forged(array $lastForgedHeights): void
    {
        Delegate::query()
            ->whereIn('address', array_keys($lastForgedHeights))
            ->where('missed_blocks', '>', 0)
            ->each(function (Delegate $delegate) use ($lastForgedHeights): void {
                if (($lastForgedHeights[$delegate->address] ?? 0) <= $delegate->missed_block_height) {
                    return;
                }

                $this->notifyOwners($delegate, CenterNotification::forgingResumed($delegate, $delegate->missed_blocks));

                $delegate->forceFill(['missed_blocks' => 0])->save();
            });
    }

    private function notifyOwners(Delegate $delegate, CenterNotification $notification): void
    {
        if ($delegate->is_resigned) {
            return;
        }

        Notification::send(
            $delegate->users()->whereNotNull('email_verified_at')->where('notify_missed_blocks', true)->get(),
            $notification,
        );
    }

    private function emailOwners(Delegate $delegate, int $height): void
    {
        if ($delegate->is_resigned) {
            return;
        }

        $delegate->users()
            ->whereNotNull('email_verified_at')
            ->where('notify_missed_blocks', true)
            ->where('notify_by_email', true)
            ->get()
            ->each(fn (User $user) => Mail::to($user)->queue(new MissedBlock(
                delegate: $delegate,
                blockHeight: $height,
                missedAt: CarbonImmutable::now(),
                reviewUrl: route('dashboard'),
            )));
    }
}
