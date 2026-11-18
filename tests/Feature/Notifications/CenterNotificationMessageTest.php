<?php

declare(strict_types=1);

use App\Enums\NotificationKind;
use App\Models\Delegate;
use App\Notifications\ActiveSetChangedNotification;
use App\Notifications\CenterNotification;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

it('builds the message for each kind of notification', function (Closure $build, NotificationKind $kind, string $message) {
    $notification = $build(
        Delegate::factory()->make(['username' => 'nova_node']),
        CarbonImmutable::parse('2026-11-12 14:30', 'America/Mexico_City'),
    );

    expect($notification)
        ->kind->toBe($kind)
        ->message->toBe($message);
})->with([
    'network upgrade' => [
        fn (Delegate $delegate, CarbonImmutable $date) => CenterNotification::networkUpgrade('3.7.0', 4318452, $date),
        NotificationKind::NetworkUpgrade,
        'Core 3.7.0 is available. Update your nodes before milestone 4,318,452 (est. 12 Nov, 20:30 UTC) to keep forging after activation.',
    ],
    'urgent network upgrade' => [
        fn () => CenterNotification::urgentNetworkUpgrade('3.7.1'),
        NotificationKind::NetworkUpgrade,
        'Core 3.7.1 is available. Upgrade as soon as possible. Details are in the release notes.',
    ],
    'regular release' => [
        fn () => CenterNotification::regularRelease('3.6.3'),
        NotificationKind::RegularRelease,
        'Core 3.6.3 is available!',
    ],
    'milestone scheduled when confirmed' => [
        fn (Delegate $delegate, CarbonImmutable $date) => CenterNotification::milestoneScheduledConfirmed(4318452, $date, '3.7.0'),
        NotificationKind::MilestoneScheduled,
        "Milestone 4,318,452 is expected to activate on 12 Nov, 20:30 UTC. You're already on Core 3.7.0, so no action is needed.",
    ],
    'milestone scheduled when unconfirmed' => [
        fn (Delegate $delegate, CarbonImmutable $date) => CenterNotification::milestoneScheduledUnconfirmed(4318452, $date, '3.7.0'),
        NotificationKind::MilestoneScheduled,
        'Milestone 4,318,452 is expected to activate on 12 Nov, 20:30 UTC. Update to Core 3.7.0 before activation.',
    ],
    'milestone time updated when confirmed' => [
        fn (Delegate $delegate, CarbonImmutable $date) => CenterNotification::milestoneTimeUpdatedConfirmed(4318452, $date),
        NotificationKind::MilestoneTimeUpdated,
        'Milestone 4,318,452 is now expected to activate on 12 Nov, 20:30 UTC. No action is needed.',
    ],
    'milestone time updated when unconfirmed' => [
        fn (Delegate $delegate, CarbonImmutable $date) => CenterNotification::milestoneTimeUpdatedUnconfirmed(4318452, $date, '3.7.0'),
        NotificationKind::MilestoneTimeUpdated,
        'Milestone 4,318,452 is now expected to activate on 12 Nov, 20:30 UTC. Update to Core 3.7.0 before activation.',
    ],
    'milestone in 24 hours when confirmed' => [
        fn () => CenterNotification::milestoneIn24HoursConfirmed(4318452, '3.7.0'),
        NotificationKind::MilestoneIn24Hours,
        'Milestone 4,318,452 activates in about 24 hours. All your delegates have confirmed Core 3.7.0.',
    ],
    'milestone in 24 hours with a delegate unconfirmed' => [
        fn (Delegate $delegate) => CenterNotification::milestoneIn24HoursUnconfirmed(4318452, collect([$delegate]), '3.7.0'),
        NotificationKind::MilestoneIn24Hours,
        'Milestone 4,318,452 activates in about 24 hours. nova_node has not confirmed upgrading to Core 3.7.0 yet.',
    ],
    'milestone in 24 hours with delegates unconfirmed' => [
        fn () => CenterNotification::milestoneIn24HoursUnconfirmed(4318452, collect([Delegate::factory()->make(['username' => 'nova_node']), Delegate::factory()->make(['username' => 'orbit'])]), '3.7.0'),
        NotificationKind::MilestoneIn24Hours,
        'Milestone 4,318,452 activates in about 24 hours. nova_node and orbit have not confirmed upgrading to Core 3.7.0 yet.',
    ],
    'milestone activated when confirmed' => [
        fn () => CenterNotification::milestoneActivatedConfirmed(4318452, '3.7.0'),
        NotificationKind::MilestoneActivated,
        'Milestone 4,318,452 is live. All your delegates are on Core 3.7.0.',
    ],
    'milestone activated with a delegate unconfirmed' => [
        fn (Delegate $delegate) => CenterNotification::milestoneActivatedUnconfirmed(4318452, collect([$delegate]), '3.7.0'),
        NotificationKind::MilestoneActivated,
        'Milestone 4,318,452 is live. nova_node has not confirmed Core 3.7.0 and may fall out of sync with the network.',
    ],
    'milestone activated with delegates unconfirmed' => [
        fn () => CenterNotification::milestoneActivatedUnconfirmed(4318452, collect([Delegate::factory()->make(['username' => 'nova_node']), Delegate::factory()->make(['username' => 'orbit']), Delegate::factory()->make(['username' => 'zenith'])]), '3.7.0'),
        NotificationKind::MilestoneActivated,
        'Milestone 4,318,452 is live. nova_node, orbit and zenith have not confirmed Core 3.7.0 and may fall out of sync with the network.',
    ],
    'upgrade threshold reached' => [
        fn () => CenterNotification::upgradeThresholdReached(35, 51, '3.7.0'),
        NotificationKind::UpgradeThresholdReached,
        '35 of 51 active delegates are on Core 3.7.0. The network upgrade has enough support to activate.',
    ],
    'missed block' => [
        fn (Delegate $delegate) => CenterNotification::missedBlock($delegate, 4318452),
        NotificationKind::MissedBlock,
        'nova_node missed a block at height 4,318,452. Check that the node is online and synced.',
    ],
    'forging resumed' => [
        fn (Delegate $delegate) => CenterNotification::forgingResumed($delegate, 3),
        NotificationKind::ForgingResumed,
        'nova_node is forging again after missing 3 blocks.',
    ],
    'forging resumed after a single missed block' => [
        fn (Delegate $delegate) => CenterNotification::forgingResumed($delegate, 1),
        NotificationKind::ForgingResumed,
        'nova_node is forging again after missing 1 block.',
    ],
    'delegate left active set' => [
        fn (Delegate $delegate) => CenterNotification::delegateLeftActiveSet($delegate, 51),
        NotificationKind::DelegateLeftActiveSet,
        'nova_node dropped out of the top 51 and is no longer forging.',
    ],
]);

it('names every delegate that joined or left the active set', function (array $joinedNames, array $leftNames, NotificationKind $kind, string $message) {
    $delegates = fn (array $names) => new Collection(array_map(fn (string $name) => Delegate::factory()->make(['username' => $name]), $names));

    expect(new ActiveSetChangedNotification(508116, $delegates($joinedNames), $delegates($leftNames)))
        ->kind->toBe($kind)
        ->message->toBe($message);
})->with([
    'one joined' => [['alpha'], [], NotificationKind::DelegateJoinedActiveSet, 'alpha joined the active set in round 508,116.'],
    'one left' => [[], ['alpha'], NotificationKind::DelegateLeftActiveSet, 'alpha left the active set in round 508,116.'],
    'several joined' => [['alpha', 'bravo', 'charlie'], [], NotificationKind::DelegateJoinedActiveSet, 'alpha, bravo and charlie joined the active set in round 508,116.'],
    'joined and left' => [['alpha'], ['bravo', 'charlie'], NotificationKind::DelegateLeftActiveSet, 'alpha joined and bravo and charlie left the active set in round 508,116.'],
]);
