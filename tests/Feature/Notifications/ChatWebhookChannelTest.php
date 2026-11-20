<?php

declare(strict_types=1);

use App\Enums\ChatApp;
use App\Enums\NotificationKind;
use App\Models\ChatWebhook;
use App\Models\User;
use App\Notifications\CenterNotification;
use App\Notifications\Channels\SlackWebhookChannel;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

const SLACK_URL = 'https://hooks.slack.com/services/T000/B000/XXXX';
const DISCORD_URL = 'https://discord.com/api/webhooks/123456/abc-DEF_789';
const TELEGRAM_URL = 'https://api.telegram.org/bot123456789:test-token/sendMessage';

beforeEach(function () {
    config(['services.telegram.bot_token' => '123456789:test-token']);

    Http::preventStrayRequests();
    Http::fake([SLACK_URL => Http::response(), DISCORD_URL => Http::response()]);
});

it('posts center notifications to slack', function () {
    ChatWebhook::factory()->create(['destination' => ['url' => SLACK_URL]])->user
        ->notify(new CenterNotification(NotificationKind::MissedBlock, 'nova_node missed a block at height 4,318,452 <&>.'));

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request) => $request->url() === SLACK_URL && $request->data() === [
        'text' => 'Missed block: nova_node missed a block at height 4,318,452 &lt;&amp;&gt;.',
        'blocks' => [
            ['type' => 'header', 'text' => ['type' => 'plain_text', 'text' => 'Missed block']],
            ['type' => 'section', 'text' => ['type' => 'plain_text', 'text' => 'nova_node missed a block at height 4,318,452 <&>.']],
        ],
    ]);
});

it('posts center notifications to discord', function () {
    ChatWebhook::factory()->discord()->create(['destination' => ['url' => DISCORD_URL]])->user
        ->notify(new CenterNotification(NotificationKind::MissedBlock, 'nova_node missed a block at height 4,318,452.'));

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request) => $request->url() === DISCORD_URL && $request->data() === [
        'embeds' => [[
            'title' => 'Missed block',
            'description' => 'nova\_node missed a block at height 4,318,452.',
            'color' => 0x007DFF,
        ]],
        'allowed_mentions' => ['parse' => []],
    ]);
});

it('sends center notifications to the connected telegram chat', function () {
    Http::fake([TELEGRAM_URL => Http::response(['ok' => true])]);

    ChatWebhook::factory()->telegram()->create()->user
        ->notify(new CenterNotification(NotificationKind::MissedBlock, 'nova_node missed a block at height 4,318,452 <&>.'));

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request) => $request->url() === TELEGRAM_URL && $request->data() === [
        'chat_id' => '-1001234567890',
        'text' => "<b>Missed block</b>\nnova_node missed a block at height 4,318,452 &lt;&amp;&gt;.",
        'parse_mode' => 'HTML',
        'link_preview_options' => ['is_disabled' => true],
    ]);
});

it('skips telegram without a bot', function () {
    config(['services.telegram.bot_token' => null]);

    ChatWebhook::factory()->telegram()->create()->user
        ->notify(new CenterNotification(NotificationKind::RegularRelease, 'Core 3.6.3 is available!'));

    Http::assertNothingSent();
});

it('turns telegram off once the bot is blocked', function () {
    Http::fake([TELEGRAM_URL => Http::response(['ok' => false, 'description' => 'Forbidden: bot was blocked by the user'], 403)]);
    $webhook = ChatWebhook::factory()->telegram()->create();

    $webhook->user->notify(new CenterNotification(NotificationKind::RegularRelease, 'Core 3.6.3 is available!'));

    expect($webhook->refresh()->enabled)->toBeFalse();
});

it('keeps telegram on when the bot token is rejected', function (int $status) {
    Http::fake([TELEGRAM_URL => Http::response(['ok' => false, 'error_code' => $status], $status)]);
    $webhook = ChatWebhook::factory()->telegram()->create();

    expect(fn () => $webhook->user->notifyNow(new CenterNotification(NotificationKind::RegularRelease, 'Core 3.6.3 is available!')))
        ->toThrow(RequestException::class);
    expect($webhook->refresh()->enabled)->toBeTrue();
})->with([
    'unauthorized' => [401],
    'malformed token' => [404],
]);

it('drops queued webhooks for a deleted user', function () {
    config(['queue.default' => 'database']);
    $user = ChatWebhook::factory()->create(['destination' => ['url' => SLACK_URL]])->user;
    $user->notify(new CenterNotification(NotificationKind::RegularRelease, 'Core 3.6.3 is available!'));

    $user->delete();
    $this->artisan('queue:work', ['--once' => true, '--stop-when-empty' => true]);

    expect(DB::table('jobs')->count())->toBe(0)
        ->and(DB::table('failed_jobs')->count())->toBe(0);
    Http::assertNothingSent();
});

it('turns off a webhook that was removed on the app side', function (ChatApp $app, string $url, mixed $response, int $status) {
    $webhook = ChatWebhook::factory()->create(['app' => $app, 'destination' => ['url' => $url]]);
    Http::fake([$url => Http::response($response, $status)]);

    $webhook->user->notify(new CenterNotification(NotificationKind::RegularRelease, 'Core 3.6.3 is available!'));

    expect($webhook->refresh()->enabled)->toBeFalse();
})->with([
    'deleted slack webhook' => [ChatApp::Slack, 'https://hooks.slack.com/services/T000/B000/GONE', 'no_service', 404],
    'archived slack channel' => [ChatApp::Slack, 'https://hooks.slack.com/services/T000/B000/GONE', 'channel_is_archived', 410],
    'deleted discord webhook' => [ChatApp::Discord, 'https://discord.com/api/webhooks/123456/gone', ['code' => 10015, 'message' => 'Unknown Webhook'], 404],
]);

it('keeps a webhook on and retries other errors', function (ChatApp $app, string $url, mixed $response, int $status) {
    $webhook = ChatWebhook::factory()->create(['app' => $app, 'destination' => ['url' => $url]]);
    Http::fake([$url => Http::response($response, $status)]);

    expect(fn () => $webhook->user->notifyNow(new CenterNotification(NotificationKind::RegularRelease, 'Core 3.6.3 is available!')))
        ->toThrow(RequestException::class);
    expect($webhook->refresh()->enabled)->toBeTrue();
})->with([
    'slack payload error' => [ChatApp::Slack, 'https://hooks.slack.com/services/T000/B000/FAIL', 'invalid_payload', 400],
    'slack outage' => [ChatApp::Slack, 'https://hooks.slack.com/services/T000/B000/FAIL', 'server error', 500],
    'discord rate limit' => [ChatApp::Discord, 'https://discord.com/api/webhooks/123456/fail', ['message' => 'You are being rate limited.', 'retry_after' => 1.5], 429],
]);

it('keeps the url out of connection errors', function () {
    Http::fake([TELEGRAM_URL => Http::failedConnection('cURL error 28 for '.TELEGRAM_URL)]);

    expect(fn () => ChatWebhook::factory()->telegram()->create()->user
        ->notifyNow(new CenterNotification(NotificationKind::RegularRelease, 'Core 3.6.3 is available!')))
        ->toThrow(ConnectionException::class, 'Could not reach Telegram.');
});

it('posts to every chat webhook the user turned on', function () {
    Http::fake([TELEGRAM_URL => Http::response(['ok' => true])]);
    $user = User::factory()
        ->has(ChatWebhook::factory()->state(['destination' => ['url' => SLACK_URL]]))
        ->has(ChatWebhook::factory()->discord()->state(['destination' => ['url' => DISCORD_URL]]))
        ->has(ChatWebhook::factory()->telegram())
        ->create();

    $user->notify(new CenterNotification(NotificationKind::RegularRelease, 'Core 3.6.3 is available!'));

    Http::assertSentCount(3);
    expect($user->centerNotifications()->count())->toBe(1);
});

it('skips chat webhooks that are turned off', function () {
    $user = ChatWebhook::factory()->disabled()->create(['destination' => ['url' => SLACK_URL]])->user;

    $user->notify(new CenterNotification(NotificationKind::RegularRelease, 'Core 3.6.3 is available!'));

    Http::assertNothingSent();
    expect($user->centerNotifications()->count())->toBe(1);
});

it('stores the center entry right away and queues the webhooks', function () {
    config(['queue.default' => 'database']);
    $user = ChatWebhook::factory()->create(['destination' => ['url' => SLACK_URL]])->user;

    $user->notify(new CenterNotification(NotificationKind::RegularRelease, 'Core 3.6.3 is available!'));

    expect($user->centerNotifications()->count())->toBe(1)
        ->and(DB::table('jobs')->count())->toBe(1);
    Http::assertNothingSent();
});

it('posts nothing for a send that is rolled back', function () {
    config(['queue.default' => 'database']);
    $user = ChatWebhook::factory()->create(['destination' => ['url' => SLACK_URL]])->user;

    rescue(fn () => DB::transaction(function () use ($user): void {
        $user->notify(new CenterNotification(NotificationKind::RegularRelease, 'Core 3.6.3 is available!'));

        throw new RuntimeException('The send failed.');
    }), report: false);

    expect($user->centerNotifications()->count())->toBe(0)
        ->and(DB::table('jobs')->count())->toBe(0);
});

it('skips a webhook paused after the notification was queued', function () {
    $webhook = ChatWebhook::factory()->create(['destination' => ['url' => SLACK_URL]]);
    $webhook->update(['enabled' => false]);

    new SlackWebhookChannel()->send(
        $webhook->user->fresh(),
        new CenterNotification(NotificationKind::RegularRelease, 'Core 3.6.3 is available!'),
    );

    Http::assertNothingSent();
});

it('only stores center notifications for notifiables without chat webhooks', function () {
    $notification = new CenterNotification(NotificationKind::RegularRelease, 'Core 3.6.3 is available!');

    expect($notification->via(new AnonymousNotifiable))->toBe(['database']);
});
