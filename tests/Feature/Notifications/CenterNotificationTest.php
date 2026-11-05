<?php

declare(strict_types=1);

use App\Enums\NotificationKind;
use App\Models\Delegate;
use App\Models\User;
use App\Notifications\CenterNotification;
use App\Notifications\DelegateUnclaimedAfterResigning;
use Inertia\Testing\AssertableInertia as Assert;

it('lists the newest center notifications first with the unread count', function () {
    $user = User::factory()->create();

    $this->travelTo(now()->subHour());
    $user->notify(new CenterNotification(NotificationKind::RegularRelease, 'Core 3.6.3 is available!'));
    $this->travelBack();
    $user->notify(new CenterNotification(NotificationKind::MissedBlock, 'nova_node missed a block at height 4,318,452.'));
    $user->notify(new DelegateUnclaimedAfterResigning(Delegate::factory()->create()));
    $user->centerNotifications()->where('type', NotificationKind::RegularRelease->value)->first()?->markAsRead();

    $this->actingAs($user)
        ->getJson(route('notifications.index'))
        ->assertOk()
        ->assertJsonCount(2, 'notifications')
        ->assertJsonPath('notifications.0.kind', 'missed_block')
        ->assertJsonPath('notifications.0.title', 'Missed block')
        ->assertJsonPath('notifications.0.message', 'nova_node missed a block at height 4,318,452.')
        ->assertJsonPath('notifications.0.is_read', false)
        ->assertJsonPath('notifications.1.kind', 'regular_release')
        ->assertJsonPath('notifications.1.is_read', true)
        ->assertJsonPath('unread_count', 1);
});

it('limits how many notifications are listed', function () {
    $user = User::factory()->create();
    $user->notify(new CenterNotification(NotificationKind::RegularRelease, 'first'));
    $user->notify(new CenterNotification(NotificationKind::RegularRelease, 'second'));

    $this->actingAs($user)
        ->getJson(route('notifications.index', ['limit' => 1]))
        ->assertOk()
        ->assertJsonCount(1, 'notifications')
        ->assertJsonPath('unread_count', 2);
});

it('rejects a limit out of range', function (int $limit) {
    $this->actingAs(User::factory()->create())
        ->getJson(route('notifications.index', ['limit' => $limit]))
        ->assertJsonValidationErrors('limit');
})->with([0, 101]);

it('only lists the notifications of the logged in user', function () {
    User::factory()->create()->notify(new CenterNotification(NotificationKind::RegularRelease, 'not yours'));

    $this->actingAs(User::factory()->create())
        ->getJson(route('notifications.index'))
        ->assertJsonCount(0, 'notifications');
});

it('requires a logged in user', function () {
    $this->getJson(route('notifications.index'))->assertUnauthorized();
});

it('shares the unread count of center notifications', function () {
    $user = User::factory()->create();
    $user->notify(new CenterNotification(NotificationKind::NetworkUpgrade, 'Core 3.6.3 is available.'));
    $user->notify(new DelegateUnclaimedAfterResigning(Delegate::factory()->create()));

    $this->actingAs($user)
        ->get(route('settings.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('unreadNotificationsCount', 1));
});

it('shares no unread notifications with admins', function () {
    $admin = User::factory()->admin()->create();
    $admin->notify(new CenterNotification(NotificationKind::NetworkUpgrade, 'Core 3.6.3 is available.'));

    $this->actingAs($admin)
        ->get(route('admin.overview'))
        ->assertInertia(fn (Assert $page) => $page->where('unreadNotificationsCount', 0));
});

it('titles each kind of notification', function (NotificationKind $kind, string $title) {
    $user = User::factory()->create();
    $user->notify(new CenterNotification($kind, 'message'));

    $this->actingAs($user)
        ->getJson(route('notifications.index'))
        ->assertJsonPath('notifications.0.title', $title);
})->with([
    [NotificationKind::NetworkUpgrade, 'Network upgrade'],
    [NotificationKind::RegularRelease, 'Regular release'],
    [NotificationKind::MilestoneScheduled, 'Milestone scheduled'],
    [NotificationKind::MilestoneTimeUpdated, 'Milestone time updated'],
    [NotificationKind::MilestoneIn24Hours, 'Milestone in 24 hours'],
    [NotificationKind::MilestoneActivated, 'Milestone activated'],
    [NotificationKind::UpgradeThresholdReached, 'Upgrade threshold reached'],
    [NotificationKind::MissedBlock, 'Missed block'],
    [NotificationKind::MissedBlocks, 'Missed blocks'],
    [NotificationKind::ForgingResumed, 'Forging resumed'],
    [NotificationKind::DelegateJoinedActiveSet, 'Delegate joined active set'],
    [NotificationKind::DelegateLeftActiveSet, 'Delegate left active set'],
]);
