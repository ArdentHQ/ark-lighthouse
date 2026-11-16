<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The kinds of notification shown in the notification center. The value is
 * stored as the database notification type.
 */
enum NotificationKind: string
{
    case NetworkUpgrade = 'network_upgrade';
    case RegularRelease = 'regular_release';
    case MilestoneScheduled = 'milestone_scheduled';
    case MilestoneTimeUpdated = 'milestone_time_updated';
    case MilestoneIn24Hours = 'milestone_in_24_hours';
    case MilestoneActivated = 'milestone_activated';
    case UpgradeThresholdReached = 'upgrade_threshold_reached';
    case MissedBlock = 'missed_block';
    case ForgingResumed = 'forging_resumed';
    case DelegateJoinedActiveSet = 'delegate_joined_active_set';
    case DelegateLeftActiveSet = 'delegate_left_active_set';

    public function title(): string
    {
        return match ($this) {
            self::NetworkUpgrade => __('Network upgrade'),
            self::RegularRelease => __('Regular release'),
            self::MilestoneScheduled => __('Milestone scheduled'),
            self::MilestoneTimeUpdated => __('Milestone time updated'),
            self::MilestoneIn24Hours => __('Milestone in 24 hours'),
            self::MilestoneActivated => __('Milestone activated'),
            self::UpgradeThresholdReached => __('Upgrade threshold reached'),
            self::MissedBlock => __('Missed block'),
            self::ForgingResumed => __('Forging resumed'),
            self::DelegateJoinedActiveSet => __('Delegate joined active set'),
            self::DelegateLeftActiveSet => __('Delegate left active set'),
        };
    }

    /**
     * The user preference that turns the kind on or off, or null when it is
     * always sent.
     */
    public function preference(): ?string
    {
        return match ($this) {
            self::RegularRelease => 'notify_releases',
            self::MilestoneScheduled, self::MilestoneTimeUpdated, self::MilestoneIn24Hours, self::MilestoneActivated => 'notify_milestone_reminders',
            self::MissedBlock, self::ForgingResumed => 'notify_missed_blocks',
            self::DelegateJoinedActiveSet, self::DelegateLeftActiveSet => 'notify_active_set_changes',
            self::NetworkUpgrade, self::UpgradeThresholdReached => null,
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
