<?php

declare(strict_types=1);

use App\Actions\Telegram\ConnectTelegramChat;
use App\Enums\ChatApp;
use App\Models\ChatWebhook;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

const TELEGRAM_SETTINGS_SEND_URL = 'https://api.telegram.org/bot123456789:test-token/sendMessage';

beforeEach(function () {
    config([
        'services.telegram.bot_token' => '123456789:test-token',
        'services.telegram.bot_username' => 'LighthouseBot',
    ]);

    Http::preventStrayRequests();
});

it('opens the bot with a code that connects the user', function (string $chatType, string $parameter) {
    $user = User::factory()->withDelegate()->create();

    $location = $this->actingAs($user)
        ->get(route('chat-webhooks.telegram.connect', $chatType))
        ->assertRedirect()
        ->headers->get('Location');

    expect($location)->toStartWith("https://t.me/LighthouseBot?{$parameter}=");

    app(ConnectTelegramChat::class)->connect(Str::after($location, '='), ['chat_id' => '42', 'chat_title' => 'Alice']);

    expect($user->chatWebhooks()->sole()->destination)->toBe(['chat_id' => '42', 'chat_title' => 'Alice']);
})->with([
    'private chat' => ['chat', 'start'],
    'group' => ['group', 'startgroup'],
]);

it('connects with a user id the cache returns as a string', function () {
    $user = User::factory()->withDelegate()->create();
    $code = app(ConnectTelegramChat::class)->code($user);
    Cache::put("telegram-connect:{$code}", (string) $user->id);

    expect(app(ConnectTelegramChat::class)->connect($code, ['chat_id' => '42', 'chat_title' => 'Alice'])?->is($user))->toBeTrue();
});

it('does not offer telegram without a bot', function () {
    config(['services.telegram.bot_token' => null]);

    $this->actingAs(User::factory()->withDelegate()->create())
        ->get(route('chat-webhooks.telegram.connect', 'chat'))
        ->assertNotFound();
});

it('only accepts chats and groups', function () {
    $this->actingAs(User::factory()->withDelegate()->create())
        ->get('/settings/webhooks/telegram/connect/channel')
        ->assertNotFound();
});

it('does not let guests connect telegram', function () {
    $this->get(route('chat-webhooks.telegram.connect', 'chat'))->assertRedirect(route('login'));
});

it('does not take a telegram chat from the settings form', function () {
    $this->actingAs(User::factory()->withDelegate()->create())
        ->put(route('chat-webhooks.update', ChatApp::Telegram), ['destination' => ['chat_id' => '42']])
        ->assertForbidden();

    expect(ChatWebhook::query()->count())->toBe(0);
});

it('sends a test message to the connected chat', function () {
    Http::fake([TELEGRAM_SETTINGS_SEND_URL => Http::response(['ok' => true])]);
    $webhook = ChatWebhook::factory()->telegram()->for(User::factory()->withDelegate())->create();

    $this->actingAs($webhook->user)
        ->post(route('chat-webhooks.check', ChatApp::Telegram))
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast.title', 'Test message sent');

    Http::assertSent(fn (Request $request) => $request['chat_id'] === '-1001234567890');
});

it('reports a chat that rejects the test message', function () {
    Http::fake([TELEGRAM_SETTINGS_SEND_URL => Http::response(['ok' => false], 403)]);
    $webhook = ChatWebhook::factory()->telegram()->for(User::factory()->withDelegate())->create();

    $this->actingAs($webhook->user)
        ->post(route('chat-webhooks.check', ChatApp::Telegram))
        ->assertSessionHasErrors(['destination' => 'Telegram did not accept the test message. Connect the chat again.']);
});

it('does not report a test message as sent without a bot', function () {
    config(['services.telegram.bot_token' => null]);
    $webhook = ChatWebhook::factory()->telegram()->for(User::factory()->withDelegate())->create();

    $this->actingAs($webhook->user)
        ->post(route('chat-webhooks.check', ChatApp::Telegram))
        ->assertNotFound();

    Http::assertNothingSent();
});

it('needs a connected chat to send a test message', function () {
    $this->actingAs(User::factory()->withDelegate()->create())
        ->post(route('chat-webhooks.check', ChatApp::Telegram))
        ->assertNotFound();

    Http::assertNothingSent();
});
