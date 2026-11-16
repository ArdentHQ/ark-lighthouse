<?php

declare(strict_types=1);

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

it('should point the bot at the telegram webhook', function () {
    config([
        'services.telegram.bot_token' => '123456789:test-token',
        'services.telegram.webhook_secret' => 'lighthouse-webhook-secret',
    ]);
    Http::preventStrayRequests();
    Http::fake(['https://api.telegram.org/bot123456789:test-token/setWebhook' => Http::response(['ok' => true])]);

    $this->artisan('telegram:webhook')
        ->expectsOutputToContain(route('telegram.webhook'))
        ->assertSuccessful();

    Http::assertSent(fn (Request $request) => $request->data() === [
        'url' => route('telegram.webhook'),
        'secret_token' => 'lighthouse-webhook-secret',
        'allowed_updates' => ['message'],
    ]);
});

it('should keep the bot token out of a connection error', function () {
    config([
        'services.telegram.bot_token' => '123456789:test-token',
        'services.telegram.webhook_secret' => 'lighthouse-webhook-secret',
    ]);
    Http::preventStrayRequests();
    Http::fake(['https://api.telegram.org/bot123456789:test-token/setWebhook' => Http::failedConnection('cURL error 28 for https://api.telegram.org/bot123456789:test-token/setWebhook')]);

    expect(fn () => $this->artisan('telegram:webhook')->run())
        ->toThrow(ConnectionException::class, 'Could not reach Telegram.');
});

it('should need the bot token and webhook secret', function (?string $token, ?string $secret) {
    config(['services.telegram.bot_token' => $token, 'services.telegram.webhook_secret' => $secret]);
    Http::preventStrayRequests();

    $this->artisan('telegram:webhook')
        ->expectsOutputToContain('Set TELEGRAM_BOT_TOKEN and TELEGRAM_WEBHOOK_SECRET first.')
        ->assertFailed();
})->with([
    'no token' => [null, 'lighthouse-webhook-secret'],
    'no secret' => ['123456789:test-token', null],
]);
