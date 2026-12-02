<?php

declare(strict_types=1);

use App\Enums\ChatApp;
use App\Models\ChatWebhook;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

const SLACK_HOOK_URL = 'https://hooks.slack.com/services/T000/B000/XXXX';
const DISCORD_HOOK_URL = 'https://discord.com/api/webhooks/123456/abc-DEF_789';

beforeEach(function () {
    Http::preventStrayRequests();
});

function enableTelegramBot(): void
{
    config([
        'services.telegram.bot_token' => '123456789:test-token',
        'services.telegram.bot_username' => 'LighthouseBot',
    ]);
}

it('saves a new webhook url encrypted and turns the app on after a test message', function (ChatApp $app, string $url, string $messageKey) {
    config()->set('networks.overrides.delegate_term_singular', 'validator');
    Http::fake([$url => Http::response()]);

    $user = User::factory()->withDelegate()->create();

    $this->actingAs($user)
        ->from(route('settings.edit'))
        ->put(route('notifications.update'), notificationSettings([
            'chat_webhooks' => [$app->value => ['enabled' => true, 'destination' => ['url' => $url]]],
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('settings.edit'))
        ->assertInertiaFlash('toast.title', 'Notification settings updated');

    expect($user->chatWebhooks()->sole())
        ->app->toBe($app)
        ->enabled->toBeTrue()
        ->destination->toBe(['url' => $url])
        ->and(DB::table('chat_webhooks')->value('destination'))->not->toContain($url);

    Http::assertSent(fn (Request $request) => $request->url() === $url
        && str_contains((string) data_get($request->data(), $messageKey), 'notifications from ARK Lighthouse are set up')
        && str_contains((string) data_get($request->data(), $messageKey), 'validator alerts'));
})->with([
    [ChatApp::Slack, SLACK_HOOK_URL, 'blocks.1.text.text'],
    [ChatApp::Discord, DISCORD_HOOK_URL, 'embeds.0.description'],
]);

it('replaces the webhook url and turns the app back on', function () {
    $newUrl = 'https://hooks.slack.com/services/T111/B111/YYYY';
    Http::fake([$newUrl => Http::response()]);

    $webhook = ChatWebhook::factory()->disabled()->for(User::factory()->withDelegate())->create();

    $this->actingAs($webhook->user)
        ->put(route('notifications.update'), notificationSettings([
            'chat_webhooks' => ['slack' => ['enabled' => true, 'destination' => ['url' => $newUrl]]],
        ]))
        ->assertSessionHasNoErrors();

    expect($webhook->refresh())
        ->enabled->toBeTrue()
        ->destination->toBe(['url' => $newUrl]);
});

it('turns an app back on without a test message when its url is unchanged', function () {
    $webhook = ChatWebhook::factory()->disabled()->for(User::factory()->withDelegate())->create();

    $this->actingAs($webhook->user)
        ->put(route('notifications.update'), notificationSettings([
            'chat_webhooks' => ['slack' => ['enabled' => true, 'destination' => ['url' => SLACK_HOOK_URL]]],
        ]))
        ->assertSessionHasNoErrors();

    expect($webhook->refresh()->enabled)->toBeTrue();

    Http::assertNothingSent();
});

it('pauses an app without touching its url', function () {
    $webhook = ChatWebhook::factory()->for(User::factory()->withDelegate())->create();

    $this->actingAs($webhook->user)
        ->put(route('notifications.update'), notificationSettings())
        ->assertSessionHasNoErrors();

    expect($webhook->refresh())
        ->enabled->toBeFalse()
        ->destination->toBe(['url' => SLACK_HOOK_URL]);
});

it('does not save a webhook for an app that stays off', function () {
    $user = User::factory()->withDelegate()->create();

    $this->actingAs($user)
        ->put(route('notifications.update'), notificationSettings([
            'chat_webhooks' => ['discord' => ['enabled' => false, 'destination' => ['url' => 'not a url']]],
        ]))
        ->assertSessionHasNoErrors();

    expect($user->chatWebhooks()->count())->toBe(0);
});

it('requires a url to turn an app on', function (?array $destination, string $errorKey) {
    $this->actingAs(User::factory()->withDelegate()->create())
        ->put(route('notifications.update'), notificationSettings([
            'chat_webhooks' => ['discord' => ['enabled' => true, 'destination' => $destination]],
        ]))
        ->assertSessionHasErrors([$errorKey => 'Enter a webhook URL to turn on Discord notifications.']);
})->with([
    'empty url' => [['url' => ''], 'chat_webhooks.discord.destination.url'],
    'no destination' => [null, 'chat_webhooks.discord.destination'],
]);

it('rejects destination fields the app does not use', function () {
    $this->actingAs(User::factory()->withDelegate()->create())
        ->put(route('notifications.update'), notificationSettings([
            'chat_webhooks' => ['slack' => ['enabled' => true, 'destination' => ['url' => SLACK_HOOK_URL, 'token' => 'secret']]],
        ]))
        ->assertSessionHasErrors('chat_webhooks.slack.destination');

    Http::assertNothingSent();
});

it('only accepts webhook urls of the chat app', function (ChatApp $app, string $url) {
    $this->actingAs(User::factory()->withDelegate()->create())
        ->put(route('notifications.update'), notificationSettings([
            'chat_webhooks' => [$app->value => ['enabled' => true, 'destination' => ['url' => $url]]],
        ]))
        ->assertSessionHasErrors(["chat_webhooks.{$app->value}.destination.url" => "Enter a valid {$app->label()} webhook URL."]);

    Http::assertNothingSent();
})->with([
    'discord url for slack' => [ChatApp::Slack, DISCORD_HOOK_URL],
    'slack url for discord' => [ChatApp::Discord, SLACK_HOOK_URL],
    'lookalike slack host' => [ChatApp::Slack, 'https://hooks.slack.com.example.com/services/T000/B000/XXXX'],
    'plain http' => [ChatApp::Slack, 'http://hooks.slack.com/services/T000/B000/XXXX'],
    'internal address' => [ChatApp::Discord, 'http://127.0.0.1/api/webhooks/1/abc'],
]);

it('saves nothing when a webhook rejects the test message', function (Closure $response) {
    Http::fake([SLACK_HOOK_URL => $response]);

    $user = User::factory()->withDelegate()->create(['notify_missed_blocks' => false]);

    $this->actingAs($user)
        ->put(route('notifications.update'), notificationSettings([
            'notify_missed_blocks' => true,
            'chat_webhooks' => ['slack' => ['enabled' => true, 'destination' => ['url' => SLACK_HOOK_URL]]],
        ]))
        ->assertSessionHasErrors(['chat_webhooks.slack' => 'The webhook URL is invalid or no longer active. Please check the URL and try again.']);

    expect($user->refresh()->notify_missed_blocks)->toBeFalse()
        ->and($user->chatWebhooks()->count())->toBe(0);
})->with([
    'rejected' => [fn () => fn () => Http::response('invalid_token', 403)],
    'unreachable' => [fn () => fn () => throw new ConnectionException('Connection refused')],
]);

it('turns telegram on and off without touching the connected chat', function (bool $enabled) {
    enableTelegramBot();

    $webhook = ChatWebhook::factory()->telegram()->for(User::factory()->withDelegate())->create(['enabled' => ! $enabled]);
    $destination = $webhook->destination;

    $this->actingAs($webhook->user)
        ->put(route('notifications.update'), notificationSettings([
            'chat_webhooks' => ['telegram' => ['enabled' => $enabled, 'destination' => null]],
        ]))
        ->assertSessionHasNoErrors();

    expect($webhook->refresh())
        ->enabled->toBe($enabled)
        ->destination->toBe($destination);

    Http::assertNothingSent();
})->with([true, false]);

it('needs a connected chat to turn telegram on', function () {
    enableTelegramBot();

    $user = User::factory()->withDelegate()->create();

    $this->actingAs($user)
        ->put(route('notifications.update'), notificationSettings([
            'chat_webhooks' => ['telegram' => ['enabled' => true, 'destination' => null]],
        ]))
        ->assertSessionHasErrors(['chat_webhooks.telegram' => 'Connect a chat to turn on Telegram notifications.']);

    expect($user->chatWebhooks()->count())->toBe(0);
});

it('does not take telegram settings without a bot', function () {
    $this->actingAs(User::factory()->withDelegate()->create())
        ->put(route('notifications.update'), notificationSettings([
            'chat_webhooks' => ['telegram' => ['enabled' => false, 'destination' => null]],
        ]))
        ->assertSessionHasErrors('chat_webhooks');
});

it('only saves active set changes and email without a claimed delegate', function () {
    $user = User::factory()->create([
        'notify_releases' => true,
        'notify_milestone_reminders' => true,
        'notify_missed_blocks' => true,
    ]);
    $webhook = ChatWebhook::factory()->for($user)->create();

    $this->actingAs($user)
        ->put(route('notifications.update'), [
            'notify_releases' => false,
            'notify_milestone_reminders' => false,
            'notify_missed_blocks' => false,
            'notify_active_set_changes' => false,
            'notify_by_email' => false,
            'chat_webhooks' => ['slack' => ['enabled' => false, 'destination' => null]],
        ])
        ->assertSessionHasNoErrors();

    expect($user->refresh())
        ->notify_releases->toBeTrue()
        ->notify_milestone_reminders->toBeTrue()
        ->notify_missed_blocks->toBeTrue()
        ->notify_active_set_changes->toBeFalse()
        ->notify_by_email->toBeFalse()
        ->and($webhook->refresh()->enabled)->toBeTrue();
});

it('requires active set changes and email without a claimed delegate', function () {
    $this->actingAs(User::factory()->create())
        ->put(route('notifications.update'))
        ->assertSessionHasErrors(['notify_active_set_changes', 'notify_by_email'])
        ->assertSessionDoesntHaveErrors(['notify_releases', 'chat_webhooks']);
});

it('does not let guests change notification settings', function () {
    $this->put(route('notifications.update'), notificationSettings([
        'chat_webhooks' => ['slack' => ['enabled' => true, 'destination' => ['url' => SLACK_HOOK_URL]]],
    ]))->assertRedirect(route('login'));

    Http::assertNothingSent();
});
