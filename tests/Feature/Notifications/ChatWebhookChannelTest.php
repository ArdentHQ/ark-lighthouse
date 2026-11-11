<?php

declare(strict_types=1);

use App\Enums\NotificationKind;
use App\Models\ChatWebhook;
use App\Models\User;
use App\Notifications\CenterNotification;
use App\Notifications\Channels\SlackWebhookChannel;
use Illuminate\Http\Client\Request;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

const SLACK_URL = 'https://hooks.slack.com/services/T000/B000/XXXX';
const DISCORD_URL = 'https://discord.com/api/webhooks/123456/abc-DEF_789';

beforeEach(function () {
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

it('posts to every chat webhook the user turned on', function () {
    $user = User::factory()
        ->has(ChatWebhook::factory()->state(['destination' => ['url' => SLACK_URL]]))
        ->has(ChatWebhook::factory()->discord()->state(['destination' => ['url' => DISCORD_URL]]))
        ->create();

    $user->notify(new CenterNotification(NotificationKind::RegularRelease, 'Core 3.6.3 is available!'));

    Http::assertSentCount(2);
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
