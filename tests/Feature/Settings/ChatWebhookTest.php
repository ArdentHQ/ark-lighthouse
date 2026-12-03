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

it('saves a webhook url encrypted and turns the app on', function (ChatApp $app, string $url) {
    $user = User::factory()->withDelegate()->create();

    $this->actingAs($user)
        ->from(route('settings.edit'))
        ->put(route('chat-webhooks.update', $app), ['destination' => ['url' => $url]])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('settings.edit'))
        ->assertInertiaFlash('toast.title', "{$app->label()} webhook saved");

    expect($user->chatWebhooks()->sole())
        ->app->toBe($app)
        ->enabled->toBeTrue()
        ->destination->toBe(['url' => $url])
        ->and(DB::table('chat_webhooks')->value('destination'))->not->toContain($url);
})->with([
    [ChatApp::Slack, SLACK_WEBHOOK_URL],
    [ChatApp::Discord, DISCORD_WEBHOOK_URL],
]);

it('replaces the webhook url and turns the app back on', function () {
    $webhook = ChatWebhook::factory()->disabled()->for(User::factory()->withDelegate())->create();
    $newUrl = 'https://hooks.slack.com/services/T111/B111/YYYY';

    $this->actingAs($webhook->user)
        ->put(route('chat-webhooks.update', ChatApp::Slack), ['destination' => ['url' => $newUrl]])
        ->assertSessionHasNoErrors();

    expect($webhook->refresh())
        ->enabled->toBeTrue()
        ->destination->toBe(['url' => $newUrl]);
});

it('requires a url to save a webhook', function (array $payload, string $errorKey) {
    $this->actingAs(User::factory()->withDelegate()->create())
        ->put(route('chat-webhooks.update', ChatApp::Discord), $payload)
        ->assertSessionHasErrors([$errorKey => 'Enter a webhook URL to turn on Discord notifications.']);
})->with([
    'empty url' => [['destination' => ['url' => '']], 'destination.url'],
    'no destination' => [[], 'destination'],
]);

it('rejects destination fields the app does not use', function () {
    $this->actingAs(User::factory()->withDelegate()->create())
        ->put(route('chat-webhooks.update', ChatApp::Slack), ['destination' => ['url' => SLACK_WEBHOOK_URL, 'token' => 'secret']])
        ->assertSessionHasErrors('destination');
});

it('only accepts webhook urls of the chat app', function (ChatApp $app, string $url) {
    $user = User::factory()->withDelegate()->create();

    $this->actingAs($user)
        ->put(route('chat-webhooks.update', $app), ['destination' => ['url' => $url]])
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

it('pauses and resumes an app without touching its url', function (bool $enabled) {
    $webhook = ChatWebhook::factory()->for(User::factory()->withDelegate())->create(['enabled' => ! $enabled]);

    $this->actingAs($webhook->user)
        ->put(route('chat-webhooks.toggle', ChatApp::Slack), ['enabled' => $enabled])
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast.title', 'Slack settings updated');

    expect($webhook->refresh())
        ->enabled->toBe($enabled)
        ->destination->toBe(['url' => SLACK_WEBHOOK_URL]);
})->with([true, false]);

it('only pauses apps the user saved a webhook for', function () {
    ChatWebhook::factory()->for(User::factory()->withDelegate())->create();

    $this->actingAs(User::factory()->withDelegate()->create())
        ->putJson(route('chat-webhooks.toggle', ChatApp::Slack), ['enabled' => false])
        ->assertNotFound();

    expect(ChatWebhook::query()->sole()->enabled)->toBeTrue();
});

it('posts a test message to the webhook', function (ChatApp $app, string $url, string $messageKey) {
    config()->set('networks.overrides.delegate_term_singular', 'validator');
    Http::fake([$url => Http::response()]);

    $this->actingAs(User::factory()->withDelegate()->create())
        ->from(route('settings.edit'))
        ->post(route('chat-webhooks.check', $app), ['destination' => ['url' => $url]])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('settings.edit'))
        ->assertInertiaFlash('toast.title', 'Test message sent');

    Http::assertSent(fn (Request $request) => $request->url() === $url
        && str_contains((string) data_get($request->data(), $messageKey), 'notifications from ARK Lighthouse are set up')
        && str_contains((string) data_get($request->data(), $messageKey), 'validator alerts'));
})->with([
    [ChatApp::Slack, SLACK_WEBHOOK_URL, 'blocks.1.text.text'],
    [ChatApp::Discord, DISCORD_WEBHOOK_URL, 'embeds.0.description'],
]);

it('reports a webhook that rejects the test message', function () {
    Http::fake([SLACK_WEBHOOK_URL => Http::response('invalid_token', 403)]);

    $this->actingAs(User::factory()->withDelegate()->create())
        ->post(route('chat-webhooks.check', ChatApp::Slack), ['destination' => ['url' => SLACK_WEBHOOK_URL]])
        ->assertSessionHasErrors(['destination.url' => 'Slack did not accept the test message. Check the webhook URL and try again.']);
});

it('reports an app that could not be reached', function () {
    Http::fake([SLACK_WEBHOOK_URL => Http::failedConnection()]);

    $this->actingAs(User::factory()->withDelegate()->create())
        ->post(route('chat-webhooks.check', ChatApp::Slack), ['destination' => ['url' => SLACK_WEBHOOK_URL]])
        ->assertSessionHasErrors(['destination.url' => 'Slack could not be reached. Try again in a moment.']);
});

it('deletes the chat webhooks with the user', function () {
    $webhook = ChatWebhook::factory()->for(User::factory()->withDelegate())->create();

    $webhook->user->delete();

    expect(ChatWebhook::query()->count())->toBe(0);
});

it('does not let users without a claimed delegate change chat apps', function (string $method, string $url) {
    config(['services.telegram.bot_token' => '123456789:test-token', 'services.telegram.bot_username' => 'LighthouseBot']);
    Http::fake();
    $webhook = ChatWebhook::factory()->create();

    $this->actingAs($webhook->user)
        ->call($method, $url, ['enabled' => false, 'destination' => ['url' => SLACK_WEBHOOK_URL]])
        ->assertForbidden();

    expect($webhook->refresh()->enabled)->toBeTrue();

    Http::assertNothingSent();
})->with([
    'save' => fn () => ['PUT', route('chat-webhooks.update', ChatApp::Slack)],
    'toggle' => fn () => ['PUT', route('chat-webhooks.toggle', ChatApp::Slack)],
    'check' => fn () => ['POST', route('chat-webhooks.check', ChatApp::Slack)],
    'connect telegram' => fn () => ['GET', route('chat-webhooks.telegram.connect', 'chat')],
]);

it('does not let guests change chat webhooks', function (string $method, string $route) {
    $this->call($method, route($route, ChatApp::Slack), ['enabled' => true, 'destination' => ['url' => SLACK_WEBHOOK_URL]])
        ->assertRedirect(route('login'));

    Http::assertNothingSent();
})->with([
    'save' => ['PUT', 'chat-webhooks.update'],
    'toggle' => ['PUT', 'chat-webhooks.toggle'],
    'check' => ['POST', 'chat-webhooks.check'],
]);
