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
use Closure;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;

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
                $this->notifyOwners(
                    $release,
                    NotificationKind::MilestoneScheduled,
                    fn () => CenterNotification::milestoneScheduledConfirmed($milestone->height, $activatesAt, $release->version),
                    fn () => CenterNotification::milestoneScheduledUnconfirmed($milestone->height, $activatesAt, $release->version),
                );
            }

            $this->updateProgress($release, $milestone, ['announced_activates_at' => $activatesAt]);
        } elseif (! $isWithinDay && abs($announcedActivatesAt->diffInMinutes($activatesAt)) >= self::ESTIMATE_CHANGE_MINUTES) {
            $this->notifyOwners(
                $release,
                NotificationKind::MilestoneTimeUpdated,
                fn () => CenterNotification::milestoneTimeUpdatedConfirmed($milestone->height, $activatesAt),
                fn () => CenterNotification::milestoneTimeUpdatedUnconfirmed($milestone->height, $activatesAt, $release->version),
            );

            $this->updateProgress($release, $milestone, ['announced_activates_at' => $activatesAt]);
        }

        if ($isWithinDay && self::pivotTime($milestone, 'reminded_at') === null) {
            $this->notifyOwners(
                $release,
                NotificationKind::MilestoneIn24Hours,
                fn () => CenterNotification::milestoneIn24HoursConfirmed($milestone->height, $release->version),
                fn (Collection $pending) => CenterNotification::milestoneIn24HoursUnconfirmed($milestone->height, $pending, $release->version),
                fn (Collection $delegates) => new MilestoneReminder(
                    version: $release->version,
                    activationHeight: $milestone->height,
                    activatesAt: $activatesAt,
                    delegates: $delegates,
                    reviewUrl: route('dashboard'),
                ),
            );

            $this->updateProgress($release, $milestone, ['reminded_at' => now()]);
        }
    }

    /**
     * Tell each owner of an unresigned delegate about the milestone, with
     * the message depending on whether all their delegates confirmed the
     * release or some are still pending.
     *
     * @param  Closure(): CenterNotification  $confirmed
     * @param  Closure(Collection<int, Delegate>): CenterNotification  $unconfirmed
     */
    /**
     * @param  Closure(): CenterNotification  $confirmed
     * @param  Closure(Collection<int, Delegate>): CenterNotification  $unconfirmed
     * @param  Closure(Collection<int, Delegate>): Mailable|null  $mail
     */
    private function notifyOwners(Release $release, NotificationKind $kind, Closure $confirmed, Closure $unconfirmed, ?Closure $mail = null): void
    {
        User::query()
            ->receivingNotificationsOf($kind)
            ->withUnresignedDelegate()
            ->with(['delegates' => fn (BelongsToMany $delegates) => $delegates
                ->where('is_resigned', false)
                ->notUpgradedToOrPast($release)
                ->orderByName()])
            ->each(function (User $user) use ($confirmed, $unconfirmed, $mail): void {
                $pendingDelegates = $user->delegates;

                $user->notify($pendingDelegates->isEmpty() ? $confirmed() : $unconfirmed($pendingDelegates));

                if ($mail !== null && $user->notify_by_email) {
                    Mail::to($user)->queue($mail($pendingDelegates));
                }
            });
    }

    /**
     * A milestone reached over a day ago is passed over silently, such as
     * one already behind the chain when its release was published.
     */
    private function notifyActivated(Release $release, Milestone $milestone, CarbonImmutable $activatedAt): void
    {
        if ($activatedAt->gte(now()->subDay())) {
            $this->notifyOwners(
                $release,
                NotificationKind::MilestoneActivated,
                fn () => CenterNotification::milestoneActivatedConfirmed($milestone->height, $release->version),
                fn (Collection $pending) => CenterNotification::milestoneActivatedUnconfirmed($milestone->height, $pending, $release->version),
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
