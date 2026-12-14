<?php

declare(strict_types=1);

use App\Enums\NotificationKind;
use App\Enums\ReleaseType;
use App\Jobs\NotifyMilestoneProgress;
use App\Mail\MilestoneReminder;
use App\Models\Delegate;
use App\Models\DelegateUpgrade;
use App\Models\Milestone;
use App\Models\Release;
use App\Models\User;
use App\Notifications\CenterNotification;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

/**
 * Freeze time at the last block of a chain at height 30,000,000 forging a
 * block every 8 seconds, so height 30,021,600 activates two days later, on
 * 17 Jan 2027 at 08:00 UTC.
 */
function fakeChainAtLastBlock(): void
{
    Http::preventStrayRequests();
    fakeBlockRate(height: 30_000_000, forgedAt: 1_800_000_000, secondsPerBlock: 8.0);
    test()->travelTo('2027-01-15 08:00:00');
}

/**
 * @param  array<string, mixed>  $progress
 */
function releaseWithMilestone(int $height, array $progress = [], string $version = '3.7.0'): Release
{
    $release = Release::factory()->published()->create(['type' => ReleaseType::NetworkUpgrade, 'version' => $version]);
    $release->milestones()->attach(Milestone::factory()->create(['height' => $height])->height, $progress);

    return $release;
}

function sentCenterMessage(User $user, NotificationKind $kind, string $message): void
{
    Notification::assertSentTo($user, CenterNotification::class, fn (CenterNotification $notification): bool => $notification->kind === $kind && $notification->message === $message);
}

it('should announce a newly linked milestone to owners depending on whether their delegates upgraded', function () {
    fakeChainAtLastBlock();
    Notification::fake();
    $release = releaseWithMilestone(30_021_600);
    $waiting = User::factory()->create();
    Delegate::factory()->claimed($waiting)->create();
    $upgraded = User::factory()->create();
    Delegate::factory()->claimed($upgraded)->has(DelegateUpgrade::factory()->for($release), 'upgrades')->create();
    $resigned = User::factory()->create();
    Delegate::factory()->claimed($resigned)->resigned()->create();

    NotifyMilestoneProgress::dispatchSync();

    sentCenterMessage($waiting, NotificationKind::MilestoneScheduled, 'Milestone 30,021,600 is expected to activate on 17 Jan, 08:00 UTC. Update to Core 3.7.0 before activation.');
    sentCenterMessage($upgraded, NotificationKind::MilestoneScheduled, "Milestone 30,021,600 is expected to activate on 17 Jan, 08:00 UTC. You're already on Core 3.7.0, so no action is needed.");
    Notification::assertNotSentTo($resigned, CenterNotification::class);
    $this->assertDatabaseHas('milestone_release', ['milestone_height' => 30_021_600, 'announced_activates_at' => '2027-01-17 08:00:00']);
});

it('should not send milestone notifications to owners who turned milestone reminders off', function () {
    fakeChainAtLastBlock();
    Notification::fake();
    releaseWithMilestone(30_021_600);
    $user = User::factory()->create(['notify_milestone_reminders' => false]);
    Delegate::factory()->claimed($user)->create();

    NotifyMilestoneProgress::dispatchSync();

    Notification::assertNothingSent();
});

it('should not send milestone notifications to owners who unclaimed their delegates', function () {
    fakeChainAtLastBlock();
    Notification::fake();
    releaseWithMilestone(30_021_600);
    $user = User::factory()->create();
    $user->delegates()->detach(Delegate::factory()->claimed($user)->create());

    NotifyMilestoneProgress::dispatchSync();

    Notification::assertNothingSent();
});

it('should not send milestone notifications to unverified owners', function () {
    fakeChainAtLastBlock();
    Notification::fake();
    releaseWithMilestone(30_021_600);
    Delegate::factory()->claimed(User::factory()->unverified()->create())->create();

    NotifyMilestoneProgress::dispatchSync();

    Notification::assertNothingSent();
});

it('should only remind about a milestone first linked less than a day before it activates', function () {
    fakeChainAtLastBlock();
    Notification::fake();
    releaseWithMilestone(30_005_400);
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create();

    NotifyMilestoneProgress::dispatchSync();

    Notification::assertSentToTimes($user, CenterNotification::class, 1);
    Notification::assertSentTo($user, CenterNotification::class, fn (CenterNotification $notification): bool => $notification->kind === NotificationKind::MilestoneIn24Hours);
    $this->assertDatabaseHas('milestone_release', ['milestone_height' => 30_005_400, 'announced_activates_at' => '2027-01-15 20:00:00']);
});

it('should announce the new estimate once it moved by an hour or more', function () {
    fakeChainAtLastBlock();
    Notification::fake();
    $release = releaseWithMilestone(30_021_600, ['announced_activates_at' => '2027-01-17 07:00:00']);
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create();
    $upgraded = User::factory()->create();
    Delegate::factory()->claimed($upgraded)->has(DelegateUpgrade::factory()->for($release), 'upgrades')->create();

    NotifyMilestoneProgress::dispatchSync();

    sentCenterMessage($user, NotificationKind::MilestoneTimeUpdated, 'Milestone 30,021,600 is now expected to activate on 17 Jan, 08:00 UTC. Update to Core 3.7.0 before activation.');
    sentCenterMessage($upgraded, NotificationKind::MilestoneTimeUpdated, 'Milestone 30,021,600 is now expected to activate on 17 Jan, 08:00 UTC. No action is needed.');
    $this->assertDatabaseHas('milestone_release', ['milestone_height' => 30_021_600, 'announced_activates_at' => '2027-01-17 08:00:00']);
});

it('should not announce an estimate that moved by less than an hour', function () {
    fakeChainAtLastBlock();
    Notification::fake();
    releaseWithMilestone(30_021_600, ['announced_activates_at' => '2027-01-17 07:01:00']);
    Delegate::factory()->claimed()->create();

    NotifyMilestoneProgress::dispatchSync();

    Notification::assertNothingSent();
    $this->assertDatabaseHas('milestone_release', ['milestone_height' => 30_021_600, 'announced_activates_at' => '2027-01-17 07:01:00']);
});

it('should remind owners about the delegates yet to upgrade a day before the milestone', function () {
    fakeChainAtLastBlock();
    Notification::fake();
    $earlier = Release::factory()->published()->create(['version' => '3.6.3', 'published_at' => now()->subMonth()]);
    $release = releaseWithMilestone(30_005_400, ['announced_activates_at' => '2027-01-15 20:00:00']);
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->has(DelegateUpgrade::factory()->for($earlier), 'upgrades')->create(['username' => 'alpha']);
    Delegate::factory()->claimed($user)->create(['username' => 'bravo']);
    Delegate::factory()->claimed($user)->has(DelegateUpgrade::factory()->for($release), 'upgrades')->create(['username' => 'charlie']);

    NotifyMilestoneProgress::dispatchSync();

    Notification::assertSentToTimes($user, CenterNotification::class, 1);
    sentCenterMessage($user, NotificationKind::MilestoneIn24Hours, 'Milestone 30,005,400 activates in about 24 hours. alpha and bravo have not confirmed upgrading to Core 3.7.0 yet.');
    $this->assertDatabaseHas('milestone_release', ['milestone_height' => 30_005_400, 'reminded_at' => '2027-01-15 08:00:00']);
});

it('should not remind owners about a delegate that confirmed a later release', function () {
    fakeChainAtLastBlock();
    Notification::fake();
    $release = releaseWithMilestone(30_005_400, ['announced_activates_at' => '2027-01-15 20:00:00']);
    $later = Release::factory()->published()->create(['published_at' => now()->addMinute()]);
    $sameTime = Release::factory()->published()->create();
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->has(DelegateUpgrade::factory()->for($later), 'upgrades')->create(['username' => 'skipped_ahead']);
    Delegate::factory()->claimed($user)->has(DelegateUpgrade::factory()->for($sameTime), 'upgrades')->create(['username' => 'other_release']);

    NotifyMilestoneProgress::dispatchSync();

    Notification::assertSentToTimes($user, CenterNotification::class, 1);
    sentCenterMessage($user, NotificationKind::MilestoneIn24Hours, 'Milestone 30,005,400 activates in about 24 hours. other_release has not confirmed upgrading to Core 3.7.0 yet.');
});

it('should tell owners whose delegates all upgraded that the milestone activates in a day', function () {
    fakeChainAtLastBlock();
    Notification::fake();
    $release = releaseWithMilestone(30_005_400, ['announced_activates_at' => '2027-01-15 20:00:00']);
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->has(DelegateUpgrade::factory()->for($release), 'upgrades')->create();
    Delegate::factory()->claimed($user)->resigned()->create();

    NotifyMilestoneProgress::dispatchSync();

    Notification::assertSentToTimes($user, CenterNotification::class, 1);
    sentCenterMessage($user, NotificationKind::MilestoneIn24Hours, 'Milestone 30,005,400 activates in about 24 hours. All your delegates have confirmed Core 3.7.0.');
});

it('should tell owners the milestone is live when their delegates confirmed a later release', function () {
    fakeChainAtLastBlock();
    fakeForgedBlock(29_999_000, forgedAt: 1_800_000_000 - 8_000);
    Notification::fake();
    releaseWithMilestone(29_999_000);
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->has(DelegateUpgrade::factory()->for(Release::factory()->published()->create(['published_at' => now()->addMinute()])), 'upgrades')->create();

    NotifyMilestoneProgress::dispatchSync();

    Notification::assertSentTo($user, CenterNotification::class, fn (CenterNotification $notification): bool => $notification->kind === NotificationKind::MilestoneActivated);
});

it('should not remind owners about a milestone twice', function () {
    fakeChainAtLastBlock();
    Notification::fake();
    releaseWithMilestone(30_005_400, ['announced_activates_at' => '2027-01-15 20:00:00', 'reminded_at' => '2027-01-15 07:45:00']);
    Delegate::factory()->claimed()->create();

    NotifyMilestoneProgress::dispatchSync();

    Notification::assertNothingSent();
});

it('should tell owners the milestone is live depending on whether their delegates upgraded', function () {
    fakeChainAtLastBlock();
    fakeForgedBlock(29_999_000, forgedAt: 1_800_000_000 - 8_000);
    Notification::fake();
    $release = releaseWithMilestone(29_999_000, ['announced_activates_at' => '2027-01-15 05:46:40', 'reminded_at' => '2027-01-14 06:00:00']);
    $ready = User::factory()->create();
    Delegate::factory()->claimed($ready)->has(DelegateUpgrade::factory()->for($release), 'upgrades')->create();
    Delegate::factory()->claimed($ready)->resigned()->create();
    $behind = User::factory()->create();
    Delegate::factory()->claimed($behind)->has(DelegateUpgrade::factory()->for($release), 'upgrades')->create();
    Delegate::factory()->claimed($behind)->create(['username' => 'lagging']);

    NotifyMilestoneProgress::dispatchSync();

    sentCenterMessage($ready, NotificationKind::MilestoneActivated, 'Milestone 29,999,000 is live. All your delegates are on Core 3.7.0.');
    sentCenterMessage($behind, NotificationKind::MilestoneActivated, 'Milestone 29,999,000 is live. lagging has not confirmed Core 3.7.0 and may fall out of sync with the network.');
    $this->assertDatabaseHas('milestone_release', ['milestone_height' => 29_999_000, 'activation_notified_at' => '2027-01-15 08:00:00']);
});

it('should pass over a milestone that went live over a day ago', function () {
    fakeChainAtLastBlock();
    fakeForgedBlock(29_978_400, forgedAt: 1_800_000_000 - 2 * 86_400 - 8_000);
    Notification::fake();
    $release = releaseWithMilestone(29_978_400);
    Delegate::factory()->claimed()->has(DelegateUpgrade::factory()->for($release), 'upgrades')->create();

    NotifyMilestoneProgress::dispatchSync();

    Notification::assertNothingSent();
    $this->assertDatabaseHas('milestone_release', ['milestone_height' => 29_978_400, 'activation_notified_at' => '2027-01-15 08:00:00']);
});

it('should not check milestones again once they went live', function () {
    fakeChainAtLastBlock();
    Notification::fake();
    $release = releaseWithMilestone(29_999_000, ['activation_notified_at' => '2027-01-15 07:45:00']);
    Delegate::factory()->claimed()->has(DelegateUpgrade::factory()->for($release), 'upgrades')->create();

    NotifyMilestoneProgress::dispatchSync();

    Notification::assertNothingSent();
});

it('should leave the milestones of draft releases alone', function () {
    fakeChainAtLastBlock();
    Notification::fake();
    Release::factory()->create()->milestones()->attach(Milestone::factory()->create(['height' => 30_021_600])->height);
    Delegate::factory()->claimed()->create();

    NotifyMilestoneProgress::dispatchSync();

    Notification::assertNothingSent();
    $this->assertDatabaseHas('milestone_release', ['milestone_height' => 30_021_600, 'announced_activates_at' => null]);
});

it('should wait for the network when the chain height is unknown', function () {
    Http::preventStrayRequests();
    Http::fake(['api.ark.io/api/blocks/last' => Http::response(status: 503)]);
    Notification::fake();
    releaseWithMilestone(30_021_600);
    Delegate::factory()->claimed()->create();

    NotifyMilestoneProgress::dispatchSync();

    Notification::assertNothingSent();
    $this->assertDatabaseHas('milestone_release', ['milestone_height' => 30_021_600, 'announced_activates_at' => null]);
});

it('should be scheduled to run every fifteen minutes', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn (Event $event): bool => $event->description === NotifyMilestoneProgress::class);

    expect($event?->expression)->toBe('*/15 * * * *');
});

it('should only remind owners in the notification center when they turned emails off', function (bool $notifyByEmail, int $expected) {
    fakeChainAtLastBlock();
    Notification::fake();
    Mail::fake();
    releaseWithMilestone(30_005_400, ['announced_activates_at' => '2027-01-15 20:00:00']);
    $user = User::factory()->create(['notify_by_email' => $notifyByEmail]);
    Delegate::factory()->claimed($user)->create();

    NotifyMilestoneProgress::dispatchSync();

    Notification::assertSentToTimes($user, CenterNotification::class, 1);
    Mail::assertQueuedCount($expected);
    if ($expected > 0) {
        Mail::assertQueued(MilestoneReminder::class, fn (MilestoneReminder $mail): bool => $mail->hasTo($user->email));
    }
})->with([
    'emails on' => [true, 1],
    'emails off' => [false, 0],
]);
