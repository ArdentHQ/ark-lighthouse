<?php

declare(strict_types=1);

use App\Enums\ChatApp;
use App\Models\ChatWebhook;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

const SLACK_WEBHOOK_URL = 'https://hooks.slack.com/services/T000/B000/XXXX';
const DISCORD_WEBHOOK_URL = 'https://discord.com/api/webhooks/123456/abc-DEF_789';

beforeEach(function () {
    Http::preventStrayRequests();
});

it('turns on a chat webhook and stores its destination encrypted', function (ChatApp $app, string $url) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('settings.edit'))
        ->put(route('chat-webhooks.update', $app), ['enabled' => true, 'destination' => ['url' => $url]])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('settings.edit'))
        ->assertInertiaFlash('toast.title', "{$app->label()} settings updated");

    $webhook = $user->chatWebhooks()->sole();

    expect($webhook)
        ->app->toBe($app)
        ->enabled->toBeTrue()
        ->destination->toBe(['url' => $url])
        ->and(DB::table('chat_webhooks')->value('destination'))->not->toContain($url);
})->with([
    [ChatApp::Slack, SLACK_WEBHOOK_URL],
    [ChatApp::Discord, DISCORD_WEBHOOK_URL],
]);

it('updates the existing webhook of the app', function () {
    $webhook = ChatWebhook::factory()->create();

    $this->actingAs($webhook->user)
        ->put(route('chat-webhooks.update', ChatApp::Slack), ['enabled' => false, 'destination' => ['url' => SLACK_WEBHOOK_URL]])
        ->assertSessionHasNoErrors();

    expect($webhook->user->chatWebhooks()->sole())
        ->id->toBe($webhook->id)
        ->enabled->toBeFalse()
        ->destination->toBe(['url' => SLACK_WEBHOOK_URL]);
});

it('keeps the stored destination when a chat webhook is turned off', function (array $destination) {
    $webhook = ChatWebhook::factory()->create();

    $this->actingAs($webhook->user)
        ->put(route('chat-webhooks.update', ChatApp::Slack), ['enabled' => false, 'destination' => $destination])
        ->assertSessionHasNoErrors();

    expect($webhook->refresh())
        ->enabled->toBeFalse()
        ->destination->toBe(['url' => SLACK_WEBHOOK_URL]);
})->with([
    'empty url' => [['url' => '']],
    'invalid url' => [['url' => 'https://hooks.slack.com/triggers/T000/123']],
    'another url' => [['url' => 'https://hooks.slack.com/services/T111/B111/YYYY']],
]);

it('turns a chat webhook off before it was ever set up', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('chat-webhooks.update', ChatApp::Slack), ['enabled' => false])
        ->assertSessionHasNoErrors();

    expect($user->chatWebhooks()->sole())
        ->enabled->toBeFalse()
        ->destination->toBeNull();
});

it('requires a url to turn on a chat webhook', function (array $payload, string $errorKey) {
    $this->actingAs(User::factory()->create())
        ->put(route('chat-webhooks.update', ChatApp::Discord), ['enabled' => true, ...$payload])
        ->assertSessionHasErrors([$errorKey => 'Enter a webhook URL to turn on Discord notifications.']);
})->with([
    'empty url' => [['destination' => ['url' => '']], 'destination.url'],
    'no destination' => [[], 'destination'],
]);

it('rejects destination fields the app does not use', function () {
    $this->actingAs(User::factory()->create())
        ->put(route('chat-webhooks.update', ChatApp::Slack), ['enabled' => true, 'destination' => ['url' => SLACK_WEBHOOK_URL, 'token' => 'secret']])
        ->assertSessionHasErrors('destination');
});

it('only accepts webhook urls of the chat app', function (ChatApp $app, string $url) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('chat-webhooks.update', $app), ['enabled' => true, 'destination' => ['url' => $url]])
        ->assertSessionHasErrors(['destination.url' => "Enter a valid {$app->label()} webhook URL."]);

    $this->actingAs($user)
        ->post(route('chat-webhooks.check', $app), ['destination' => ['url' => $url]])
        ->assertSessionHasErrors('destination.url');

    Http::assertNothingSent();
})->with([
    'discord url for slack' => [ChatApp::Slack, DISCORD_WEBHOOK_URL],
    'slack url for discord' => [ChatApp::Discord, SLACK_WEBHOOK_URL],
    'lookalike slack host' => [ChatApp::Slack, 'https://hooks.slack.com.example.com/services/T000/B000/XXXX'],
    'plain http' => [ChatApp::Slack, 'http://hooks.slack.com/services/T000/B000/XXXX'],
    'internal address' => [ChatApp::Discord, 'http://127.0.0.1/api/webhooks/1/abc'],
]);

it('posts a test message to the webhook', function (ChatApp $app, string $url, string $messageKey) {
    Http::fake([$url => Http::response()]);

    $this->actingAs(User::factory()->create())
        ->from(route('settings.edit'))
        ->post(route('chat-webhooks.check', $app), ['destination' => ['url' => $url]])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('settings.edit'))
        ->assertInertiaFlash('toast.title', 'Test message sent');

    Http::assertSent(fn (Request $request) => $request->url() === $url
        && str_contains((string) data_get($request->data(), $messageKey), 'notifications from ARK Lighthouse are set up'));
})->with([
    [ChatApp::Slack, SLACK_WEBHOOK_URL, 'blocks.1.text.text'],
    [ChatApp::Discord, DISCORD_WEBHOOK_URL, 'embeds.0.description'],
]);

it('reports a webhook that rejects the test message', function () {
    Http::fake([SLACK_WEBHOOK_URL => Http::response('invalid_token', 403)]);

    $this->actingAs(User::factory()->create())
        ->post(route('chat-webhooks.check', ChatApp::Slack), ['destination' => ['url' => SLACK_WEBHOOK_URL]])
        ->assertSessionHasErrors(['destination.url' => 'Slack did not accept the test message. Check the webhook URL and try again.']);
});

it('deletes the chat webhooks with the user', function () {
    $webhook = ChatWebhook::factory()->create();

    $webhook->user->delete();

    expect(ChatWebhook::query()->count())->toBe(0);
});

it('does not let guests change chat webhooks', function (string $method, string $route) {
    $this->call($method, route($route, ChatApp::Slack), ['enabled' => true, 'destination' => ['url' => SLACK_WEBHOOK_URL]])
        ->assertRedirect(route('login'));

    Http::assertNothingSent();
})->with([
    'update' => ['PUT', 'chat-webhooks.update'],
    'check' => ['POST', 'chat-webhooks.check'],
]);
