<?php

declare(strict_types=1);

use App\Enums\NotificationKind;
use App\Mail\ActiveSetChanged;
use App\Models\ChatWebhook;
use App\Models\Delegate;
use App\Models\Release;
use App\Models\User;
use App\Notifications\ActiveSetChangedNotification;
use App\Notifications\CenterNotification;
use App\Notifications\Channels\DiscordWebhookChannel;
use App\Notifications\Channels\SlackWebhookChannel;
use App\Notifications\DelegateActiveSetChangedNotification;
use App\Notifications\DelegateUnclaimedAfterResigning;
use App\Notifications\ReleasePublishedNotification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Notifications\SendQueuedNotifications;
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

it('redirects browser visits to the dashboard', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('notifications.index'))
        ->assertRedirect(route('dashboard'));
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

it('shares the unread count with admins', function () {
    $admin = User::factory()->admin()->create();
    $admin->notify(CenterNotification::upgradeThresholdReached(36, 53, '3.6.3'));

    $this->actingAs($admin)
        ->get(route('admin.overview'))
        ->assertInertia(fn (Assert $page) => $page->where('unreadNotificationsCount', 1));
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
    [NotificationKind::ForgingResumed, 'Forging resumed'],
    [NotificationKind::DelegateJoinedActiveSet, 'Delegate joined active set'],
    [NotificationKind::DelegateLeftActiveSet, 'Delegate left active set'],
]);

it('marks a notification as read', function () {
    $user = User::factory()->create();
    $user->notify(new CenterNotification(NotificationKind::RegularRelease, 'first'));
    $user->notify(new CenterNotification(NotificationKind::MissedBlock, 'second'));
    $notification = $user->centerNotifications()->where('type', NotificationKind::RegularRelease->value)->sole();

    $this->actingAs($user)
        ->postJson(route('notifications.read', $notification->id))
        ->assertOk()
        ->assertJsonPath('unread_count', 1);

    expect($notification->fresh()->read_at)->not->toBeNull();
});

it('marks every notification as read', function () {
    $user = User::factory()->create();
    $user->notify(new CenterNotification(NotificationKind::RegularRelease, 'first'));
    $user->notify(new CenterNotification(NotificationKind::MissedBlock, 'second'));

    $this->actingAs($user)
        ->postJson(route('notifications.read-all'))
        ->assertOk()
        ->assertJsonPath('unread_count', 0);

    expect($user->centerNotifications()->whereNull('read_at')->count())->toBe(0);
});

it('deletes a notification', function () {
    $user = User::factory()->create();
    $user->notify(new CenterNotification(NotificationKind::RegularRelease, 'first'));
    $user->notify(new CenterNotification(NotificationKind::MissedBlock, 'second'));
    $notification = $user->centerNotifications()->where('type', NotificationKind::RegularRelease->value)->sole();

    $this->actingAs($user)
        ->deleteJson(route('notifications.destroy', $notification->id))
        ->assertOk()
        ->assertJsonPath('unread_count', 1);

    expect($user->centerNotifications()->pluck('type')->all())->toBe([NotificationKind::MissedBlock->value]);
});

it('deletes every center notification and keeps the rest', function () {
    $user = User::factory()->create();
    $user->notify(new CenterNotification(NotificationKind::RegularRelease, 'first'));
    $user->notify(new CenterNotification(NotificationKind::MissedBlock, 'second'));
    $user->notify(new DelegateUnclaimedAfterResigning(Delegate::factory()->create()));

    $this->actingAs($user)
        ->deleteJson(route('notifications.destroy-all'))
        ->assertOk()
        ->assertJsonPath('unread_count', 0);

    expect($user->centerNotifications()->count())->toBe(0)
        ->and($user->notifications()->count())->toBe(1);
});

it('does not touch the notifications of another user', function (string $method, string $route) {
    $owner = User::factory()->create();
    $owner->notify(new CenterNotification(NotificationKind::RegularRelease, 'not yours'));
    $notification = $owner->centerNotifications()->sole();

    $this->actingAs(User::factory()->create())
        ->json($method, route($route, $notification->id))
        ->assertNotFound();

    expect($notification->fresh())->not->toBeNull()
        ->and($notification->fresh()->read_at)->toBeNull();
})->with([
    'mark as read' => ['POST', 'notifications.read'],
    'delete' => ['DELETE', 'notifications.destroy'],
]);

it('does not let guests change notifications', function (string $method, string $route) {
    $this->json($method, route($route))->assertUnauthorized();
})->with([
    'mark all as read' => ['POST', 'notifications.read-all'],
    'delete all' => ['DELETE', 'notifications.destroy-all'],
]);

it('lists a change to the active set in the notification center and posts it to the enabled chat apps', function () {
    $user = User::factory()->create();
    ChatWebhook::factory()->for($user)->create();
    ChatWebhook::factory()->discord()->for($user)->create();
    ChatWebhook::factory()->telegram()->disabled()->for($user)->create();
    $notification = new ActiveSetChangedNotification(508116, new Collection([Delegate::factory()->make()]), new Collection);

    expect($notification->via($user))->toEqualCanonicalizing(['database', SlackWebhookChannel::class, DiscordWebhookChannel::class]);
});

it('emails each delegate\'s change to the active set to each recipient', function () {
    [$first, $second] = User::factory()->count(2)->create();
    $delegate = Delegate::factory()->make(['username' => 'alpha']);
    $notification = new DelegateActiveSetChangedNotification($delegate, true, 5);

    expect($notification->via($first))->toBe(['mail'])
        ->and($notification->toMail($first))->toBeInstanceOf(ActiveSetChanged::class)
        ->and($notification->toMail($first)->to)->toBe([['name' => $first->name, 'address' => $first->email]])
        ->and($notification->toMail($second)->to)->toBe([['name' => $second->name, 'address' => $second->email]]);
});

it('drops the active set email when its delegate was deleted before it ran', function () {
    $user = User::factory()->create();
    $queued = new SendQueuedNotifications($user, new DelegateActiveSetChangedNotification(Delegate::factory()->create(), true, 5), ['mail']);

    expect($queued->deleteWhenMissingModels)->toBeTrue();
});

it('sends a release to the notification center and by email', function () {
    $user = User::factory()->create();
    $notification = new ReleasePublishedNotification(Release::factory()->published()->create(), new Collection, null);

    expect($notification->via($user))->toBe(['database', 'mail']);
});
