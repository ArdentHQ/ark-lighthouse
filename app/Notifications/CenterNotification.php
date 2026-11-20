<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\NotificationKind;
use App\Models\Delegate;
use App\Models\User;
use App\Notifications\Contracts\SendsChatMessage;
use App\Notifications\Messages\ChatMessage;
use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Collection;

/**
 * A short heads up listed in the user's notification center. The details
 * live in the matching email, so only the message is stored.
 *
 * Webhooks are queued so a slow or broken one never holds up the others,
 * while the center entry is stored right away. Both wait for an open
 * transaction to commit, so a send that is rolled back posts nothing.
 */
#[Tries(3)]
#[DeleteWhenMissingModels]
#[Backoff(60, 300)]
class CenterNotification extends Notification implements SendsChatMessage, ShouldQueueAfterCommit
{
    use Queueable;

    public function __construct(
        public readonly NotificationKind $kind,
        public readonly string $message,
    ) {}

    public static function networkUpgrade(string $version, int $height, CarbonInterface $activatesAt): self
    {
        return new self(NotificationKind::NetworkUpgrade, __('Core :version is available. Update your nodes before milestone :height (est. :date) to keep forging after activation.', [
            'version' => $version,
            'height' => self::height($height),
            'date' => self::date($activatesAt),
        ]));
    }

    /**
     * A network upgrade without a milestone, such as an urgent fix.
     */
    public static function urgentNetworkUpgrade(string $version): self
    {
        return new self(NotificationKind::NetworkUpgrade, __('Core :version is available. Upgrade as soon as possible. Details are in the release notes.', [
            'version' => $version,
        ]));
    }

    public static function regularRelease(string $version): self
    {
        return new self(NotificationKind::RegularRelease, __('Core :version is available!', ['version' => $version]));
    }

    public static function milestoneScheduledConfirmed(int $height, CarbonInterface $activatesAt, string $version): self
    {
        return new self(NotificationKind::MilestoneScheduled, __('Milestone :height is expected to activate on :date. You\'re already on Core :version, so no action is needed.', [
            'height' => self::height($height),
            'date' => self::date($activatesAt),
            'version' => $version,
        ]));
    }

    public static function milestoneScheduledUnconfirmed(int $height, CarbonInterface $activatesAt, string $version): self
    {
        return new self(NotificationKind::MilestoneScheduled, __('Milestone :height is expected to activate on :date. Update to Core :version before activation.', [
            'height' => self::height($height),
            'date' => self::date($activatesAt),
            'version' => $version,
        ]));
    }

    public static function milestoneTimeUpdatedConfirmed(int $height, CarbonInterface $activatesAt): self
    {
        return new self(NotificationKind::MilestoneTimeUpdated, __('Milestone :height is now expected to activate on :date. No action is needed.', [
            'height' => self::height($height),
            'date' => self::date($activatesAt),
        ]));
    }

    public static function milestoneTimeUpdatedUnconfirmed(int $height, CarbonInterface $activatesAt, string $version): self
    {
        return new self(NotificationKind::MilestoneTimeUpdated, __('Milestone :height is now expected to activate on :date. Update to Core :version before activation.', [
            'height' => self::height($height),
            'date' => self::date($activatesAt),
            'version' => $version,
        ]));
    }

    public static function milestoneIn24HoursConfirmed(int $height, string $version): self
    {
        return new self(NotificationKind::MilestoneIn24Hours, __('Milestone :height activates in about 24 hours. All your delegates have confirmed Core :version.', [
            'height' => self::height($height),
            'version' => $version,
        ]));
    }

    /**
     * @param  Collection<int, Delegate>  $delegates  the owner's delegates still to confirm the release
     */
    public static function milestoneIn24HoursUnconfirmed(int $height, Collection $delegates, string $version): self
    {
        return new self(NotificationKind::MilestoneIn24Hours, trans_choice('Milestone :height activates in about 24 hours. :delegate has not confirmed upgrading to Core :version yet.|Milestone :height activates in about 24 hours. :delegate have not confirmed upgrading to Core :version yet.', $delegates->count(), [
            'height' => self::height($height),
            'delegate' => self::delegateNames($delegates),
            'version' => $version,
        ]));
    }

    public static function milestoneActivatedConfirmed(int $height, string $version): self
    {
        return new self(NotificationKind::MilestoneActivated, __('Milestone :height is live. All your delegates are on Core :version.', [
            'height' => self::height($height),
            'version' => $version,
        ]));
    }

    /**
     * @param  Collection<int, Delegate>  $delegates  the owner's delegates still to confirm the release
     */
    public static function milestoneActivatedUnconfirmed(int $height, Collection $delegates, string $version): self
    {
        return new self(NotificationKind::MilestoneActivated, trans_choice('Milestone :height is live. :delegate has not confirmed Core :version and may fall out of sync with the network.|Milestone :height is live. :delegate have not confirmed Core :version and may fall out of sync with the network.', $delegates->count(), [
            'height' => self::height($height),
            'delegate' => self::delegateNames($delegates),
            'version' => $version,
        ]));
    }

    public static function upgradeThresholdReached(int $upgradedCount, int $activeSetSize, string $version): self
    {
        return new self(NotificationKind::UpgradeThresholdReached, __(':count of :active active delegates are on Core :version. The network upgrade has enough support to activate.', [
            'count' => $upgradedCount,
            'active' => $activeSetSize,
            'version' => $version,
        ]));
    }

    public static function missedBlock(Delegate $delegate, int $height): self
    {
        return new self(NotificationKind::MissedBlock, __(':delegate missed a block at height :height. Check that the node is online and synced.', [
            'delegate' => $delegate->displayName(),
            'height' => self::height($height),
        ]));
    }

    public static function forgingResumed(Delegate $delegate, int $missedCount): self
    {
        return new self(NotificationKind::ForgingResumed, trans_choice(':delegate is forging again after missing :count block.|:delegate is forging again after missing :count blocks.', $missedCount, [
            'delegate' => $delegate->displayName(),
            'count' => $missedCount,
        ]));
    }

    public static function delegateLeftActiveSet(Delegate $delegate, int $activeSetSize): self
    {
        return new self(NotificationKind::DelegateLeftActiveSet, __(':delegate dropped out of the top :active and is no longer forging.', [
            'delegate' => $delegate->displayName(),
            'active' => $activeSetSize,
        ]));
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        if (! $notifiable instanceof User) {
            return ['database'];
        }

        return ['database', ...$notifiable->chatWebhookChannels()];
    }

    /**
     * @return array<string, string>
     */
    public function viaConnections(): array
    {
        return ['database' => 'sync'];
    }

    /**
     * Store the kind as the type so the center can list only its own notifications.
     */
    public function databaseType(object $notifiable): string
    {
        return $this->kind->value;
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array{message: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'message' => $this->message,
        ];
    }

    public function toChatMessage(object $notifiable): ChatMessage
    {
        return new ChatMessage($this->kind->title(), $this->message);
    }

    /**
     * @param  Collection<int, Delegate>  $delegates
     */
    private static function delegateNames(Collection $delegates): string
    {
        return $delegates->map(fn (Delegate $delegate): string => $delegate->displayName())->join(', ', ' and ');
    }

    private static function height(int $height): string
    {
        return number_format($height);
    }

    /**
     * Matches the estimate shown in the release email.
     */
    private static function date(CarbonInterface $date): string
    {
        return $date->copy()->utc()->format('j M, H:i').' UTC';
    }
}
