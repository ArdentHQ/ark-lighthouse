<?php

declare(strict_types=1);

use App\Enums\ReleaseType;
use App\Mail\ReleasePublished;
use App\Models\ChatWebhook;
use App\Models\Delegate;
use App\Models\DelegateUpgrade;
use App\Models\Milestone;
use App\Models\Release;
use App\Models\ReleaseNotification;
use App\Models\User;
use App\Notifications\ReleasePublishedNotification;
use Illuminate\Http\Client\Request;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

it('should email the user about their unresigned delegates by rank', function () {
    Notification::fake();
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create(['username' => 'second', 'rank' => 12]);
    Delegate::factory()->claimed($user)->create(['username' => 'first', 'rank' => 3]);
    Delegate::factory()->claimed($user)->resigned()->create(['username' => 'resigned']);
    $release = Release::factory()->published()->create();
    $email = queueReleaseEmail($release, $user);

    runQueuedEmail($email);

    expect(sentNotificationMails()->contains(fn (Mailable $mail): bool => $mail instanceof ReleasePublished && $mail->hasTo($user->email)
        && $mail->release->is($release)
        && $mail->delegates->pluck('username')->all() === ['first', 'second']))->toBeTrue();
});

it('should show which of the user\'s delegates already confirmed the release', function () {
    Notification::fake();
    $user = User::factory()->create();
    $release = Release::factory()->published()->create(['type' => ReleaseType::NetworkUpgrade]);
    Delegate::factory()->claimed($user)->create(['username' => 'pending', 'rank' => 1]);
    Delegate::factory()->claimed($user)->has(DelegateUpgrade::factory()->for($release), 'upgrades')->create(['username' => 'upgraded', 'rank' => 2]);
    $email = queueReleaseEmail($release, $user);

    runQueuedEmail($email);

    $mail = sentNotificationMails()->sole();
    $mail->assertSeeInOrderInText(['pending (Not marked as updated)', 'upgraded (Confirmed)']);
    $mail->assertSeeInOrderInHtml(['pending', 'Not marked as updated', 'upgraded', 'status-success', 'Confirmed']);
});

it('should show the activation of the milestones linked when the email is sent', function () {
    Notification::fake();
    fakeBlockRate(height: 30_000_000);
    Milestone::factory()->create(['height' => 30_010_800]);
    Milestone::factory()->create(['height' => 30_005_400]);
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create();
    $release = Release::factory()->published()->create();
    $email = queueReleaseEmail($release, $user);
    $release->milestones()->attach([30_010_800, 30_005_400]);

    runQueuedEmail($email);

    expect(sentNotificationMails()->contains(fn (Mailable $mail): bool => $mail instanceof ReleasePublished && $mail->activation?->height === 30_005_400))->toBeTrue();
});

it('should record the email to the user for each emailed delegate, keeping earlier sends', function () {
    $user = User::factory()->create();
    $emailed = Delegate::factory()->claimed($user)->create();
    Delegate::factory()->claimed($user)->resigned()->create();
    Delegate::factory()->claimed()->create();
    $release = Release::factory()->published()->create();

    runQueuedEmail(queueReleaseEmail($release, $user));
    runQueuedEmail(queueReleaseEmail($release, $user));

    expect(ReleaseNotification::query()->get(['user_id', 'delegate_id'])->toArray())->toBe([
        ['user_id' => $user->id, 'delegate_id' => $emailed->id],
        ['user_id' => $user->id, 'delegate_id' => $emailed->id],
    ]);
});

it('should email the user once when a failed send is retried', function () {
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create();
    $release = Release::factory()->published()->create();
    $email = queueReleaseEmail($release, $user);
    $sentCount = 0;
    Event::listen(MessageSent::class, function () use (&$sentCount): void {
        $sentCount++;
    });
    Event::listen(MessageSending::class, fn () => throw new RuntimeException('SMTP unavailable'));

    expect(fn () => runQueuedEmail($email))->toThrow(RuntimeException::class);
    expect(ReleaseNotification::query()->exists())->toBeFalse()
        ->and($user->notifications()->exists())->toBeFalse();

    Event::forget(MessageSending::class);
    runQueuedEmail($email);

    expect($sentCount)->toBe(1)
        ->and(ReleaseNotification::query()->count())->toBe(1)
        ->and($user->notifications()->count())->toBe(1);
});

it('should log each failed attempt and the email given up on', function () {
    Log::spy();
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create();
    $release = Release::factory()->published()->create();
    $email = queueReleaseEmail($release, $user);
    Event::listen(MessageSending::class, fn () => throw new RuntimeException('SMTP unavailable'));

    expect(fn () => runQueuedEmail($email))->toThrow(RuntimeException::class);
    $email->failed(new RuntimeException('SMTP unavailable'));

    $context = ['release_id' => $release->id, 'user_id' => $user->id, 'send_id' => $email->sendId];
    Log::shouldHaveReceived('warning')->with('Release email attempt failed', [...$context, 'attempt' => 1, 'error' => 'SMTP unavailable']);
    Log::shouldHaveReceived('error')->with('Release email was not sent', [...$context, 'error' => 'SMTP unavailable']);
});

it('should log a failed attempt whichever step fails', function () {
    Log::spy();
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create();
    $release = Release::factory()->published()->create();
    $email = queueReleaseEmail($release, $user);
    ReleaseNotification::creating(fn () => throw new RuntimeException('Database unavailable'));

    expect(fn () => runQueuedEmail($email))->toThrow(RuntimeException::class);

    Log::shouldHaveReceived('warning')->with('Release email attempt failed', [
        'release_id' => $release->id,
        'user_id' => $user->id,
        'send_id' => $email->sendId,
        'attempt' => 1,
        'error' => 'Database unavailable',
    ]);
});

it('should not email about a release unpublished before their turn', function () {
    Notification::fake();
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create();
    $release = Release::factory()->published()->create();
    $email = queueReleaseEmail($release, $user);
    $release->update(['published_at' => null]);

    runQueuedEmail($email);

    expect(sentNotificationMails())->toBeEmpty();
    expect(ReleaseNotification::query()->exists())->toBeFalse();
});

it('should respect a release preference turned off before their turn for regular releases only', function (ReleaseType $type, int $expected) {
    Notification::fake();
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create();
    $email = queueReleaseEmail(Release::factory()->published()->create(['type' => $type]), $user);
    $user->forceFill(['notify_releases' => false])->save();

    runQueuedEmail($email);

    expect(sentNotificationMails())->toHaveCount($expected);
})->with([
    'regular release' => [ReleaseType::Regular, 0],
    'network upgrade' => [ReleaseType::NetworkUpgrade, 1],
]);

it('should not email a user whose delegates all resigned before their turn', function () {
    Notification::fake();
    $user = User::factory()->create();
    $delegate = Delegate::factory()->claimed($user)->create();
    $email = queueReleaseEmail(Release::factory()->published()->create(), $user);
    $delegate->update(['is_resigned' => true]);

    runQueuedEmail($email);

    expect(sentNotificationMails())->toBeEmpty();
});

it('should list the release in the user\'s notification center', function (ReleaseType $type, array $milestoneHeights, string $kind, string $message) {
    Http::preventStrayRequests();
    fakeBlockRate(height: 30_000_000, forgedAt: 1_800_000_000, secondsPerBlock: 8.0);
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create();
    $release = Release::factory()->published()->create(['type' => $type, 'version' => '3.7.0']);
    $release->milestones()->attach(array_map(fn (int $height): int => Milestone::factory()->create(['height' => $height])->height, $milestoneHeights));
    $email = queueReleaseEmail($release, $user);

    runQueuedEmail($email);

    expect($user->notifications->sole())
        ->type->toBe($kind)
        ->data->toBe(['message' => $message]);
})->with([
    'regular release' => [ReleaseType::Regular, [], 'regular_release', 'Core 3.7.0 is available!'],
    'network upgrade at a milestone' => [
        ReleaseType::NetworkUpgrade,
        [30_005_400],
        'network_upgrade',
        'Core 3.7.0 is available. Update your nodes before milestone 30,005,400 (est. 15 Jan, 20:00 UTC) to keep forging after activation.',
    ],
    'network upgrade without a milestone' => [
        ReleaseType::NetworkUpgrade,
        [],
        'network_upgrade',
        'Core 3.7.0 is available. Upgrade as soon as possible. Details are in the release notes.',
    ],
]);

it('should post the release to each of the user\'s chat apps', function () {
    config(['services.telegram.bot_token' => '123456789:test-token']);
    Http::preventStrayRequests();
    Http::fake([
        'hooks.slack.com/*' => Http::response(),
        'discord.com/*' => Http::response(),
        'api.telegram.org/*' => Http::response(['ok' => true]),
    ]);
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create();
    ChatWebhook::factory()->for($user)->create();
    ChatWebhook::factory()->discord()->for($user)->create();
    ChatWebhook::factory()->telegram()->for($user)->create();
    $email = queueReleaseEmail(Release::factory()->published()->create(['version' => '3.7.0']), $user);
    $sentCount = 0;
    Event::listen(MessageSent::class, function () use (&$sentCount): void {
        $sentCount++;
    });

    runQueuedEmail($email);

    expect($sentCount)->toBe(1)
        ->and($user->notifications()->count())->toBe(1);
    Http::assertSentCount(3);
    Http::assertSent(fn (Request $request) => $request->url() === 'https://hooks.slack.com/services/T000/B000/XXXX'
        && $request['text'] === 'Regular release: Core 3.7.0 is available!');
    Http::assertSent(fn (Request $request) => $request->url() === 'https://discord.com/api/webhooks/123456/abc-DEF_789'
        && $request['embeds'][0]['title'] === 'Regular release'
        && $request['embeds'][0]['description'] === 'Core 3.7.0 is available!');
    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.telegram.org/bot123456789:test-token/sendMessage'
        && $request['chat_id'] === '-1001234567890'
        && $request['text'] === "<b>Regular release</b>\nCore 3.7.0 is available!");
});

it('should not post the release to a chat app the user turned off', function () {
    Http::preventStrayRequests();
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create();
    ChatWebhook::factory()->disabled()->for($user)->create();

    runQueuedEmail(queueReleaseEmail(Release::factory()->published()->create(), $user));

    Http::assertNothingSent();
});

it('should not list the release in the notification center when the email is not recorded', function () {
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create();
    $email = queueReleaseEmail(Release::factory()->published()->create(), $user);
    ReleaseNotification::creating(fn () => throw new RuntimeException('Database unavailable'));

    expect(fn () => runQueuedEmail($email))->toThrow(RuntimeException::class);

    expect($user->notifications()->exists())->toBeFalse();
});

it('should only list the release in the notification center when the user turned emails off', function () {
    Notification::fake();
    $user = User::factory()->create(['notify_by_email' => false]);
    Delegate::factory()->claimed($user)->create();
    $release = Release::factory()->published()->create();

    runQueuedEmail(queueReleaseEmail($release, $user));

    expect(sentNotificationMails())->toBeEmpty();
    Notification::assertSentTo($user, ReleasePublishedNotification::class, fn (ReleasePublishedNotification $notification, array $channels): bool => $channels === ['database']);
    $this->assertDatabaseHas('release_notifications', ['release_id' => $release->id, 'user_id' => $user->id]);
});
