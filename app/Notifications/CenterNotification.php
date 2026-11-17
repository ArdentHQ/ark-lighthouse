<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\NotificationKind;
use App\Models\Delegate;
use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Mail\Mailable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Arr;

/**
 * The center entry is stored right away, while the email is queued so a
 * slow mail server never holds up the sender.
 */
class CenterNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly NotificationKind $kind,
        public readonly string $message,
        public readonly ?Mailable $mail = null,
    ) {}

    public function withMail(Mailable $mail): self
    {
        return new self($this->kind, $this->message, $mail);
    }

    /**
     * A change that includes a delegate leaving is listed as one that left,
     * since it needs attention.
     *
     * @param  Collection<int, Delegate>  $joined
     * @param  Collection<int, Delegate>  $left
     */
    public static function activeSetChanged(int $round, Collection $joined, Collection $left): self
    {
        $joinedNames = self::delegateNames($joined);
        $leftNames = self::delegateNames($left);
        $replacements = ['joined' => $joinedNames, 'left' => $leftNames, 'round' => number_format($round)];

        return match (true) {
            $left->isEmpty() => new self(NotificationKind::DelegateJoinedActiveSet, __(':joined joined the active set in round :round.', $replacements)),
            $joined->isEmpty() => new self(NotificationKind::DelegateLeftActiveSet, __(':left left the active set in round :round.', $replacements)),
            default => new self(NotificationKind::DelegateLeftActiveSet, __(':joined joined and :left left the active set in round :round.', $replacements)),
        };
    }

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

    public static function milestoneScheduled(int $height, CarbonInterface $activatesAt, string $version): self
    {
        return new self(NotificationKind::MilestoneScheduled, __('Milestone :height is expected to activate on :date. Update to Core :version before activation.', [
            'height' => self::height($height),
            'date' => self::date($activatesAt),
            'version' => $version,
        ]));
    }

    public static function milestoneTimeUpdated(int $height, CarbonInterface $activatesAt, string $version): self
    {
        return new self(NotificationKind::MilestoneTimeUpdated, __('Milestone :height is now expected to activate on :date. Update to Core :version before activation.', [
            'height' => self::height($height),
            'date' => self::date($activatesAt),
            'version' => $version,
        ]));
    }

    public static function milestoneIn24Hours(int $height, Delegate $delegate, string $currentVersion): self
    {
        return new self(NotificationKind::MilestoneIn24Hours, __('Milestone :height activates in about 24 hours. :delegate is still on Core :version.', [
            'height' => self::height($height),
            'delegate' => $delegate->displayName(),
            'version' => $currentVersion,
        ]));
    }

    /**
     * A reminder for a delegate that never confirmed upgrading, so its
     * current version is unknown.
     */
    public static function milestoneIn24HoursUnconfirmed(int $height, Delegate $delegate, string $requiredVersion): self
    {
        return new self(NotificationKind::MilestoneIn24Hours, __('Milestone :height activates in about 24 hours. :delegate has not confirmed upgrading to Core :version yet.', [
            'height' => self::height($height),
            'delegate' => $delegate->displayName(),
            'version' => $requiredVersion,
        ]));
    }

    public static function milestoneActivated(int $height, string $version): self
    {
        return new self(NotificationKind::MilestoneActivated, __('Milestone :height is live. All your delegates are on Core :version.', [
            'height' => self::height($height),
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
        return $this->mail === null ? ['database'] : ['database', 'mail'];
    }

    /**
     * @return array<string, string>
     */
    public function viaConnections(): array
    {
        return ['database' => 'sync'];
    }

    /**
     * The email is copied for each recipient, since one notification can be
     * sent to many users.
     */
    public function toMail(object $notifiable): ?Mailable
    {
        return $this->mail === null ? null : (clone $this->mail)->to($notifiable);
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

    /**
     * @param  Collection<int, Delegate>  $delegates
     */
    private static function delegateNames(Collection $delegates): string
    {
        return Arr::join($delegates->map(fn (Delegate $delegate): string => $delegate->displayName())->all(), ', ', ' and ');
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
