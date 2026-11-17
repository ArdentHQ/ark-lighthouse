<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Data\BlockRate;
use App\Enums\NotificationKind;
use App\Mail\MilestoneReminder;
use App\Models\Delegate;
use App\Models\Milestone;
use App\Models\Release;
use App\Models\User;
use App\Notifications\CenterNotification;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

class NotifyMilestoneProgress implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    /**
     * How far the activation estimate has to move from the one users were
     * told about before the new estimate is announced.
     */
    private const int ESTIMATE_CHANGE_MINUTES = 60;

    public int $uniqueFor = 900;

    /**
     * Tell the owners of delegates about the milestones of published
     * releases: when one is scheduled, when its estimate moves, a day before
     * it activates, and once it is live.
     */
    public function handle(): void
    {
        $blockRate = BlockRate::current();

        if ($blockRate === null) {
            return;
        }

        Release::query()
            ->published()
            ->whereHas('milestones', self::notYetActivated(...))
            ->with(['milestones' => self::notYetActivated(...)])
            ->each(fn (Release $release) => $release->milestones->each(
                fn (Milestone $milestone) => $this->notifyProgress($release, $milestone, $blockRate),
            ));
    }

    private function notifyProgress(Release $release, Milestone $milestone, BlockRate $blockRate): void
    {
        if ($milestone->height <= $blockRate->height) {
            $this->notifyActivated($release, $milestone, $blockRate->timeOfHeight($milestone->height));

            return;
        }

        $activatesAt = $blockRate->timeOfHeight($milestone->height);
        $isWithinDay = $activatesAt->lte(now()->addDay());
        $announcedActivatesAt = self::pivotTime($milestone, 'announced_activates_at');

        if ($announcedActivatesAt === null) {
            if (! $isWithinDay) {
                $this->notifyOwnersToUpgrade($release, CenterNotification::milestoneScheduled($milestone->height, $activatesAt, $release->version));
            }

            $this->updateProgress($release, $milestone, ['announced_activates_at' => $activatesAt]);
        } elseif (! $isWithinDay && abs($announcedActivatesAt->diffInMinutes($activatesAt)) >= self::ESTIMATE_CHANGE_MINUTES) {
            $this->notifyOwnersToUpgrade($release, CenterNotification::milestoneTimeUpdated($milestone->height, $activatesAt, $release->version));

            $this->updateProgress($release, $milestone, ['announced_activates_at' => $activatesAt]);
        }

        if ($isWithinDay && self::pivotTime($milestone, 'reminded_at') === null) {
            $this->remindOwners($release, $milestone);

            $this->updateProgress($release, $milestone, ['reminded_at' => now()]);
        }
    }

    private function notifyOwnersToUpgrade(Release $release, CenterNotification $notification): void
    {
        Notification::send(
            User::query()->receivingNotificationsOf($notification->kind)->withDelegateNotUpgradedTo($release)->get(),
            $notification,
        );
    }

    /**
     * One reminder for each delegate still to confirm the upgrade.
     */
    private function remindOwners(Release $release, Milestone $milestone): void
    {
        $activatesAt = CarbonImmutable::now()->addDay();

        User::query()
            ->receivingNotificationsOf(NotificationKind::MilestoneIn24Hours)
            ->withDelegateNotUpgradedTo($release)
            ->each(function (User $user) use ($release, $milestone, $activatesAt): void {
                $delegates = $user->delegates()
                    ->where('is_resigned', false)
                    ->notUpgradedToOrPast($release)
                    ->withConfirmedVersion()
                    ->orderByName()
                    ->get();

                $delegates->each(fn (Delegate $delegate) => $user->notify(self::reminder($release, $milestone, $delegate)));

                Mail::to($user)->queue(new MilestoneReminder(
                    version: $release->version,
                    activationHeight: $milestone->height,
                    activatesAt: $activatesAt,
                    delegates: $delegates,
                    reviewUrl: route('dashboard'),
                ));
            });
    }

    /**
     * The reminder names the version the delegate last confirmed, if any.
     */
    private static function reminder(Release $release, Milestone $milestone, Delegate $delegate): CenterNotification
    {
        /** @var string|null $confirmedVersion */
        $confirmedVersion = $delegate->getAttribute('confirmed_version');

        return $confirmedVersion === null
            ? CenterNotification::milestoneIn24HoursUnconfirmed($milestone->height, $delegate, $release->version)
            : CenterNotification::milestoneIn24Hours($milestone->height, $delegate, $confirmedVersion);
    }

    /**
     * Only owners whose every delegate confirmed the upgrade hear it went
     * live. A milestone reached over a day ago is passed over silently, such
     * as one already behind the chain when its release was published.
     */
    private function notifyActivated(Release $release, Milestone $milestone, CarbonImmutable $activatedAt): void
    {
        if ($activatedAt->gte(now()->subDay())) {
            Notification::send(
                User::query()
                    ->receivingNotificationsOf(NotificationKind::MilestoneActivated)
                    ->withUnresignedDelegate()
                    ->whereDoesntHave('delegates', fn (Builder $query) => $query->where('is_resigned', false)->notUpgradedToOrPast($release))
                    ->get(),
                CenterNotification::milestoneActivated($milestone->height, $release->version),
            );
        }

        $this->updateProgress($release, $milestone, ['activation_notified_at' => now()]);
    }

    /**
     * @param  array<string, mixed>  $progress
     */
    private function updateProgress(Release $release, Milestone $milestone, array $progress): void
    {
        $release->milestones()->updateExistingPivot($milestone->height, $progress);
    }

    private static function pivotTime(Milestone $milestone, string $column): ?CarbonImmutable
    {
        /** @var string|null $time */
        $time = $milestone->getRelationValue('pivot')?->getAttribute($column);

        return $time === null ? null : CarbonImmutable::parse($time);
    }

    /**
     * @param  Builder<Milestone>|BelongsToMany<Milestone, Release>  $milestones
     */
    private static function notYetActivated(Builder|BelongsToMany $milestones): void
    {
        $milestones->whereNull('milestone_release.activation_notified_at');
    }
}
