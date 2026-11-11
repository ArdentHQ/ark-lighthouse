<?php

declare(strict_types=1);

use App\Enums\DelegateStatus;
use App\Models\Delegate;
use App\Models\User;
use App\Networks\Network;
use App\Notifications\DelegateUnclaimedAfterResigning;
use Illuminate\Testing\TestResponse;
use Tests\Fixtures\TestDelegate;

const REGISTERED_WEBHOOK_TOKEN = 'a95da8109fdf0217f2738201e2bbf3b8a8ddf59b2a87eee8071a851b3bc85594';
const RESIGNED_WEBHOOK_TOKEN = '5281a1f95dd6d6d794b34b7e9ab82db3227e2f43f0bfab77eda86dc92ace7ba4';

beforeEach(function () {
    config([
        'services.ark.webhook_tokens.delegate_registered' => REGISTERED_WEBHOOK_TOKEN,
        'services.ark.webhook_tokens.delegate_resigned' => RESIGNED_WEBHOOK_TOKEN,
    ]);
});

/**
 * @param  array<string, mixed>  $data
 * @return array{timestamp: int, data: array<string, mixed>, event: string}
 */
function webhookPayload(string $event, array $data = []): array
{
    return [
        'timestamp' => 1793796552707,
        'data' => [
            'network' => app(Network::class)->address()->webhookNetworks()[0],
            'senderPublicKey' => TestDelegate::Alpha->publicKey(),
            ...$data,
        ],
        'event' => $event,
    ];
}

/**
 * @param  array<string, mixed>  $payload
 */
function sendWebhook(array $payload, ?string $authorization): TestResponse
{
    return test()->postJson(route('webhooks'), $payload, $authorization === null ? [] : ['Authorization' => $authorization]);
}

it('should store a registered delegate under the address derived from its public key', function (int $networkIndex) {
    $network = app(Network::class)->address()->webhookNetworks()[$networkIndex];
    $payload = webhookPayload('delegate.registered', [
        'network' => $network,
        'asset' => ['delegate' => ['username' => 'darkhouse']],
    ]);

    sendWebhook($payload, substr(REGISTERED_WEBHOOK_TOKEN, 0, 32))->assertNoContent();

    $delegate = Delegate::sole();
    expect($delegate)
        ->username->toBe('darkhouse')
        ->address->toBe(app(Network::class)->address()->fromPublicKey(TestDelegate::Alpha->publicKey(), $network))
        ->public_key->toBe(TestDelegate::Alpha->publicKey())
        ->and($delegate->status())->toBe(DelegateStatus::Standby);
})->with(['the first accepted network' => 0, 'the second accepted network' => 1]);

it('should not duplicate a delegate when the registration is delivered twice', function () {
    $payload = webhookPayload('delegate.registered', ['asset' => ['delegate' => ['username' => 'darkhouse']]]);

    sendWebhook($payload, substr(REGISTERED_WEBHOOK_TOKEN, 0, 32))->assertNoContent();
    sendWebhook($payload, substr(REGISTERED_WEBHOOK_TOKEN, 0, 32))->assertNoContent();

    expect(Delegate::count())->toBe(1);
});

it('should mark a resigned delegate as resigned, unclaim it and notify its owners', function () {
    $owner = User::factory()->create();
    $resigning = Delegate::factory()->claimed($owner)->create(['username' => 'darkhouse', 'public_key' => TestDelegate::Alpha->publicKey()]);
    $staying = Delegate::factory()->claimed($owner)->create();

    sendWebhook(webhookPayload('delegate.resigned'), substr(RESIGNED_WEBHOOK_TOKEN, 0, 32))->assertNoContent();

    expect($resigning->fresh())
        ->is_resigned->toBeTrue()
        ->isClaimed()->toBeFalse()
        ->and($staying->fresh()->is_resigned)->toBeFalse()
        ->and($owner->delegates->modelKeys())->toBe([$staying->id])
        ->and($owner->unreadNotifications->sole())
        ->type->toBe(DelegateUnclaimedAfterResigning::class)
        ->data->toBe(['username' => 'darkhouse', 'address' => $resigning->address]);
});

it('should leave an unknown resigned delegate to the scheduled sync', function () {
    sendWebhook(webhookPayload('delegate.resigned'), substr(RESIGNED_WEBHOOK_TOKEN, 0, 32))->assertNoContent();

    expect(Delegate::count())->toBe(0);
});

it('should reject a webhook without the matching token', function (string $event, ?string $authorization) {
    $delegate = Delegate::factory()->create(['public_key' => TestDelegate::Alpha->publicKey()]);

    $payload = webhookPayload($event, ['asset' => ['delegate' => ['username' => 'darkhouse']]]);

    sendWebhook($payload, $authorization)->assertForbidden();

    expect(Delegate::sole())
        ->is($delegate)->toBeTrue()
        ->is_resigned->toBeFalse();
})->with([
    'missing' => ['delegate.registered', null],
    'wrong' => ['delegate.registered', str_repeat('0', 32)],
    'full token' => ['delegate.registered', REGISTERED_WEBHOOK_TOKEN],
    'other event token' => ['delegate.resigned', substr(REGISTERED_WEBHOOK_TOKEN, 0, 32)],
    'unknown event' => ['wallet.vote', substr(REGISTERED_WEBHOOK_TOKEN, 0, 32)],
]);

it('should reject every webhook while its token is not configured', function () {
    config(['services.ark.webhook_tokens.delegate_resigned' => null]);
    $delegate = Delegate::factory()->create(['public_key' => TestDelegate::Alpha->publicKey()]);

    sendWebhook(webhookPayload('delegate.resigned'), '')->assertForbidden();

    expect($delegate->fresh()->is_resigned)->toBeFalse();
});

it('should require the sender and delegate details', function () {
    sendWebhook(['event' => 'delegate.registered', 'data' => []], substr(REGISTERED_WEBHOOK_TOKEN, 0, 32))
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'data.network' => 'The data.network field is required.',
            'data.senderPublicKey' => 'The data.sender public key field is required.',
            'data.asset.delegate.username' => 'The data.asset.delegate.username field is required.',
        ]);

    expect(Delegate::count())->toBe(0);
});

it('should reject a sender public key that is not a compressed public key', function () {
    $payload = webhookPayload('delegate.registered', [
        'senderPublicKey' => 'not-a-public-key',
        'asset' => ['delegate' => ['username' => 'darkhouse']],
    ]);

    sendWebhook($payload, substr(REGISTERED_WEBHOOK_TOKEN, 0, 32))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['data.senderPublicKey' => 'The data.sender public key field format is invalid.']);

    expect(Delegate::count())->toBe(0);
});

it('should reject a network it cannot derive addresses for', function () {
    $payload = webhookPayload('delegate.registered', [
        'network' => 99,
        'asset' => ['delegate' => ['username' => 'darkhouse']],
    ]);

    sendWebhook($payload, substr(REGISTERED_WEBHOOK_TOKEN, 0, 32))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['data.network' => 'The selected data.network is invalid.']);

    expect(Delegate::count())->toBe(0);
});
