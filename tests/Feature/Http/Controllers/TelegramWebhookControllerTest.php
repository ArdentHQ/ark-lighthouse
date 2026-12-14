<?php

declare(strict_types=1);

use App\Actions\Telegram\ConnectTelegramChat;
use App\Enums\ChatApp;
use App\Models\ChatWebhook;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;

const TELEGRAM_UPDATE_SECRET = 'lighthouse-webhook-secret';
const TELEGRAM_UPDATE_SEND_URL = 'https://api.telegram.org/bot123456789:test-token/sendMessage';

beforeEach(function () {
    config([
        'services.telegram.bot_token' => '123456789:test-token',
        'services.telegram.bot_username' => 'LighthouseBot',
        'services.telegram.webhook_secret' => TELEGRAM_UPDATE_SECRET,
    ]);

    Http::preventStrayRequests();
    Http::fake([TELEGRAM_UPDATE_SEND_URL => Http::response(['ok' => true])]);
});

/**
 * @param  array<string, mixed>  $chat
 */
function sendTelegramMessage(string $text, array $chat = ['id' => 42, 'type' => 'private', 'first_name' => 'Alice', 'last_name' => 'Smith'], string $secret = TELEGRAM_UPDATE_SECRET): TestResponse
{
    return test()->postJson(route('telegram.webhook'), [
        'update_id' => 1,
        'message' => ['message_id' => 7, 'chat' => $chat, 'text' => $text],
    ], ['X-Telegram-Bot-Api-Secret-Token' => $secret]);
}

it('connects the private chat a user opened the start link in', function () {
    $user = User::factory()->withDelegate()->create();
    $code = app(ConnectTelegramChat::class)->code($user);

    sendTelegramMessage("/start {$code}")->assertNoContent();

    expect($user->chatWebhooks()->sole())
        ->app->toBe(ChatApp::Telegram)
        ->enabled->toBeTrue()
        ->destination->toBe(['chat_id' => '42', 'chat_title' => 'Alice Smith']);

    Http::assertSent(fn (Request $request) => $request['chat_id'] === '42'
        && $request['text'] === 'Connected. ARK Lighthouse will post your notifications here.');
});

it('connects the group a user added the bot to', function () {
    $user = User::factory()->withDelegate()->create();
    ChatWebhook::factory()->telegram()->disabled()->for($user)->create();
    $code = app(ConnectTelegramChat::class)->code($user);

    sendTelegramMessage("/start@LighthouseBot {$code}", ['id' => -1009876543210, 'type' => 'supergroup', 'title' => 'Validator ops'])
        ->assertNoContent();

    expect($user->chatWebhooks()->sole())
        ->enabled->toBeTrue()
        ->destination->toBe(['chat_id' => '-1009876543210', 'chat_title' => 'Validator ops']);
});

it('only lets a code connect a chat once', function () {
    $user = User::factory()->withDelegate()->create();
    $code = app(ConnectTelegramChat::class)->code($user);

    sendTelegramMessage("/start {$code}");
    sendTelegramMessage("/start {$code}", ['id' => 99, 'type' => 'private', 'first_name' => 'Mallory']);

    expect($user->chatWebhooks()->sole()->destination['chat_id'])->toBe('42');
    Http::assertSent(fn (Request $request) => $request['chat_id'] === '99'
        && str_contains($request['text'], 'This link has expired or was already used.'));
});

it('does not connect a chat for a user who unclaimed their delegates since getting the code', function () {
    $user = User::factory()->withDelegate()->create();
    $code = app(ConnectTelegramChat::class)->code($user);
    $user->delegates()->detach();

    sendTelegramMessage("/start {$code}")->assertNoContent();

    expect($user->chatWebhooks()->exists())->toBeFalse();
    Http::assertSent(fn (Request $request) => $request['chat_id'] === '42'
        && str_contains($request['text'], 'This link has expired or was already used.'));
});

it('points a bare start to the settings', function () {
    sendTelegramMessage('/start')->assertNoContent();

    expect(ChatWebhook::query()->count())->toBe(0);
    Http::assertSent(fn (Request $request) => str_contains($request['text'], 'open your settings on ARK Lighthouse and connect Telegram.'));
});

it('ignores other messages', function () {
    sendTelegramMessage('hello')->assertNoContent();

    Http::assertNothingSent();
});

it('ignores a start meant for another bot', function () {
    sendTelegramMessage('/start@OtherBot abc', ['id' => -1009876543210, 'type' => 'supergroup', 'title' => 'Validator ops'])->assertNoContent();

    Http::assertNothingSent();
});

it('does not reply without a bot token', function () {
    config(['services.telegram.bot_token' => null]);

    sendTelegramMessage('/start')->assertNoContent();

    Http::assertNothingSent();
});

it('keeps the chat connected when the reply fails', function () {
    Http::fake([TELEGRAM_UPDATE_SEND_URL => Http::response(['ok' => false], 500)]);
    $user = User::factory()->withDelegate()->create();

    sendTelegramMessage('/start '.app(ConnectTelegramChat::class)->code($user))->assertNoContent();

    expect($user->chatWebhooks()->sole()->enabled)->toBeTrue();
});

it('keeps the bot token out of a failed reply it reports', function () {
    Exceptions::fake();
    Http::fake([TELEGRAM_UPDATE_SEND_URL => Http::failedConnection('cURL error 28 for '.TELEGRAM_UPDATE_SEND_URL)]);

    sendTelegramMessage('/start')->assertNoContent();

    Exceptions::assertReported(fn (ConnectionException $exception) => $exception->getMessage() === 'Could not reach Telegram.');
});

it('rejects updates without the webhook secret', function (?string $configured, string $sent) {
    config(['services.telegram.webhook_secret' => $configured]);
    $user = User::factory()->withDelegate()->create();

    sendTelegramMessage('/start '.app(ConnectTelegramChat::class)->code($user), secret: $sent)->assertForbidden();

    expect(ChatWebhook::query()->count())->toBe(0);
    Http::assertNothingSent();
})->with([
    'wrong secret' => [TELEGRAM_UPDATE_SECRET, 'guessed'],
    'no secret configured' => [null, ''],
]);
