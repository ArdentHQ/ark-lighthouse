<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Data\BlockRate;
use App\Enums\NotificationKind;
use App\Enums\ReleaseType;
use App\Enums\UserRole;
use App\Models\Delegate;
use App\Models\Release;
use App\Models\User;
use App\Notifications\CenterNotification;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Notification;

class NotifyUpgradeThresholdReached implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $uniqueFor = 900;

    /**
     * Tell every admin, once, when enough active delegates confirmed
     * a network upgrade for it to activate at its upcoming milestone. Enough
     * is more than two thirds of the active set, the share the network needs
     * to reach consensus.
     */
    public function handle(): void
    {
        $activeCount = Delegate::activeCount();
        $blockRate = BlockRate::current();

        if ($activeCount === 0 || $blockRate === null) {
            return;
        }

        $threshold = intdiv($activeCount * 2, 3) + 1;

        Release::query()
            ->published()
            ->where('type', ReleaseType::NetworkUpgrade)
            ->whereNull('upgrade_threshold_notified_at')
            ->whereHas('milestones', fn (Builder $milestones) => $milestones->where('height', '>', $blockRate->height))
            ->withConfirmedCount()
            ->get()
            ->filter(fn (Release $release): bool => (int) $release->getAttribute('confirmed_count') >= $threshold)
            ->each(fn (Release $release) => $this->notify($release, $activeCount));
    }

    /**
     * Notifying is not an edit, so updated_at stays.
     */
    private function notify(Release $release, int $activeCount): void
    {
        Release::withoutTimestamps(fn () => $release->forceFill(['upgrade_threshold_notified_at' => now()])->save());

        Notification::send(
            User::query()->receivingNotificationsOf(NotificationKind::UpgradeThresholdReached)->where('role', UserRole::Admin)->get(),
            CenterNotification::upgradeThresholdReached((int) $release->getAttribute('confirmed_count'), $activeCount, $release->version),
        );
    }
}
