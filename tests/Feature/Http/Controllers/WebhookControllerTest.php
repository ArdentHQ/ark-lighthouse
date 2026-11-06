<?php

declare(strict_types=1);

use App\Enums\DelegateStatus;
use App\Models\Delegate;
use App\Models\User;
use App\Notifications\DelegateUnclaimedAfterResigning;
use Illuminate\Testing\TestResponse;

const REGISTERED_WEBHOOK_TOKEN = 'a95da8109fdf0217f2738201e2bbf3b8a8ddf59b2a87eee8071a851b3bc85594';
const RESIGNED_WEBHOOK_TOKEN = '5281a1f95dd6d6d794b34b7e9ab82db3227e2f43f0bfab77eda86dc92ace7ba4';
const WEBHOOK_PUBLIC_KEY = '029b247dc939c62b8447e0654bb67a59dd1b050485afa7979b43fd9e803214951f';
const WEBHOOK_ADDRESS = '0x21A335Ee89dA04dbAD6D6EccBA07957a45d689EC';
const MAINNET_CHAIN_ID = 11811;
const TESTNET_CHAIN_ID = 11812;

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
            'network' => TESTNET_CHAIN_ID,
            'senderPublicKey' => WEBHOOK_PUBLIC_KEY,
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

it('should store a registered delegate under the address derived from its public key', function (int $network, string $address) {
    $payload = webhookPayload('delegate.registered', [
        'network' => $network,
        'asset' => ['delegate' => ['username' => 'darkhouse']],
    ]);

    sendWebhook($payload, substr(REGISTERED_WEBHOOK_TOKEN, 0, 32))->assertNoContent();

    $delegate = Delegate::sole();
    expect($delegate)
        ->username->toBe('darkhouse')
        ->address->toBe($address)
        ->public_key->toBe(WEBHOOK_PUBLIC_KEY)
        ->and($delegate->status())->toBe(DelegateStatus::Standby);
})->with([
    'mainnet' => [MAINNET_CHAIN_ID, WEBHOOK_ADDRESS],
    'testnet' => [TESTNET_CHAIN_ID, WEBHOOK_ADDRESS],
]);

it('should not duplicate a delegate when the registration is delivered twice', function () {
    $payload = webhookPayload('delegate.registered', ['asset' => ['delegate' => ['username' => 'darkhouse']]]);

    sendWebhook($payload, substr(REGISTERED_WEBHOOK_TOKEN, 0, 32))->assertNoContent();
    sendWebhook($payload, substr(REGISTERED_WEBHOOK_TOKEN, 0, 32))->assertNoContent();

    expect(Delegate::count())->toBe(1);
});

it('should mark a resigned delegate as resigned, unclaim it and notify its owners', function () {
    $owner = User::factory()->create();
    $resigning = Delegate::factory()->claimed($owner)->create(['username' => 'darkhouse', 'public_key' => WEBHOOK_PUBLIC_KEY]);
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
    $delegate = Delegate::factory()->create(['public_key' => WEBHOOK_PUBLIC_KEY]);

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
    $delegate = Delegate::factory()->create(['public_key' => WEBHOOK_PUBLIC_KEY]);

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
