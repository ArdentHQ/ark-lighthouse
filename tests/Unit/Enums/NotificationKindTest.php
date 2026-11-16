<?php

declare(strict_types=1);

use App\Enums\NotificationKind;

it('should be turned off by the matching user preference', function (NotificationKind $kind, ?string $preference) {
    expect($kind->preference())->toBe($preference);
})->with([
    'network upgrade' => [NotificationKind::NetworkUpgrade, null],
    'regular release' => [NotificationKind::RegularRelease, 'notify_releases'],
    'milestone scheduled' => [NotificationKind::MilestoneScheduled, 'notify_milestone_reminders'],
    'milestone time updated' => [NotificationKind::MilestoneTimeUpdated, 'notify_milestone_reminders'],
    'milestone in 24 hours' => [NotificationKind::MilestoneIn24Hours, 'notify_milestone_reminders'],
    'milestone activated' => [NotificationKind::MilestoneActivated, 'notify_milestone_reminders'],
    'upgrade threshold reached' => [NotificationKind::UpgradeThresholdReached, null],
    'missed block' => [NotificationKind::MissedBlock, 'notify_missed_blocks'],
    'forging resumed' => [NotificationKind::ForgingResumed, 'notify_missed_blocks'],
    'delegate joined active set' => [NotificationKind::DelegateJoinedActiveSet, 'notify_active_set_changes'],
    'delegate left active set' => [NotificationKind::DelegateLeftActiveSet, 'notify_active_set_changes'],
]);
