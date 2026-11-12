<?php

declare(strict_types=1);

use App\Actions\Delegates\NotifyActiveSetChanges;
use App\Enums\DelegateStatus;
use App\Enums\NotificationKind;
use App\Mail\ActiveSetChanged;
use App\Models\Delegate;
use App\Models\User;
use App\Networks\Network;
use App\Notifications\DelegateUnclaimedAfterResigning;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\Fixtures\TestDelegate;

const REGISTERED_WEBHOOK_TOKEN = 'a95da8109fdf0217f2738201e2bbf3b8a8ddf59b2a87eee8071a851b3bc85594';
const RESIGNED_WEBHOOK_TOKEN = '5281a1f95dd6d6d794b34b7e9ab82db3227e2f43f0bfab77eda86dc92ace7ba4';
const ROUND_WEBHOOK_TOKEN = 'c0f5b3e2a1d4978e6b5a4c3d2e1f0a9b8c7d6e5f4a3b2c1d0e9f8a7b6c5d4e3f';

beforeEach(function () {
    config([
        'services.ark.webhook_tokens.delegate_registered' => REGISTERED_WEBHOOK_TOKEN,
        'services.ark.webhook_tokens.delegate_resigned' => RESIGNED_WEBHOOK_TOKEN,
        'services.ark.webhook_tokens.round_created' => ROUND_WEBHOOK_TOKEN,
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
 * @param  array<string, int>  $voteBalances  Keyed by delegate address.
 * @return array{timestamp: int, data: list<array<string, mixed>>, event: string}
 */
function roundPayload(array $voteBalances, int $round = 508116): array
{
    return [
        'timestamp' => 1793876272514,
        'data' => array_map(fn (string $address, int $voteBalance): array => [
            'address' => $address,
            'attributes' => ['attributes' => ['delegate' => ['voteBalance' => (string) $voteBalance, 'round' => $round]]],
        ], array_keys($voteBalances), $voteBalances),
        'event' => 'round.created',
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
    'round token' => ['delegate.registered', substr(ROUND_WEBHOOK_TOKEN, 0, 32)],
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

it('should only remember the active set of the first round it sees', function () {
    Mail::fake();
    $owner = User::factory()->create();
    $delegate = Delegate::factory()->claimed($owner)->create();

    sendWebhook(roundPayload([$delegate->address => 100]), substr(ROUND_WEBHOOK_TOKEN, 0, 32))->assertNoContent();

    expect(Cache::get(NotifyActiveSetChanges::ACTIVE_SET_CACHE_KEY))->toBe(['round' => 508116, 'addresses' => [$delegate->address]])
        ->and($owner->notifications)->toBeEmpty();
    Mail::assertNothingQueued();
});

it('should notify the owners of delegates that joined or left the active set', function () {
    Mail::fake();
    $owner = User::factory()->create();
    $staying = Delegate::factory()->claimed($owner)->create(['username' => 'staying']);
    $joining = Delegate::factory()->claimed($owner)->create(['username' => 'joining']);
    $leaving = Delegate::factory()->claimed($owner)->create(['username' => 'leaving']);
    Cache::forever(NotifyActiveSetChanges::ACTIVE_SET_CACHE_KEY, ['round' => 508115, 'addresses' => [$staying->address, $leaving->address]]);

    sendWebhook(roundPayload([$staying->address => 200, $joining->address => 100]), substr(ROUND_WEBHOOK_TOKEN, 0, 32))->assertNoContent();

    expect($owner->centerNotifications()->oldest()->get()->map(fn ($notification) => [$notification->type, $notification->data['message']])->all())->toBe([
        [NotificationKind::DelegateJoinedActiveSet->value, 'joining joined the active set in round 508,116.'],
        [NotificationKind::DelegateLeftActiveSet->value, 'leaving left the active set in round 508,116.'],
    ])
        ->and(Cache::get(NotifyActiveSetChanges::ACTIVE_SET_CACHE_KEY))->toBe(['round' => 508116, 'addresses' => [$staying->address, $joining->address]]);
    Mail::assertQueued(ActiveSetChanged::class, fn (ActiveSetChanged $mail): bool => $mail->hasTo($owner->email)
        && $mail->round === 508116
        && $mail->joined->modelKeys() === [$joining->id]
        && $mail->left->modelKeys() === [$leaving->id]);
});

it('should send one email to an owner whose delegates changed together', function () {
    Mail::fake();
    $owner = User::factory()->create();
    $first = Delegate::factory()->claimed($owner)->create(['username' => 'alpha']);
    $second = Delegate::factory()->claimed($owner)->create(['username' => 'bravo']);
    Cache::forever(NotifyActiveSetChanges::ACTIVE_SET_CACHE_KEY, ['round' => 508115, 'addresses' => []]);

    sendWebhook(roundPayload([$second->address => 200, $first->address => 100]), substr(ROUND_WEBHOOK_TOKEN, 0, 32))->assertNoContent();

    Mail::assertQueuedCount(1);
    Mail::assertQueued(ActiveSetChanged::class, fn (ActiveSetChanged $mail): bool => $mail->joined->modelKeys() === [$first->id, $second->id]);
});

it('should notify every owner of a delegate that changed', function () {
    Mail::fake();
    [$firstOwner, $secondOwner] = User::factory()->count(2)->create();
    $delegate = Delegate::factory()->claimed($firstOwner)->create();
    $delegate->users()->attach($secondOwner);
    Cache::forever(NotifyActiveSetChanges::ACTIVE_SET_CACHE_KEY, ['round' => 508115, 'addresses' => []]);

    sendWebhook(roundPayload([$delegate->address => 100]), substr(ROUND_WEBHOOK_TOKEN, 0, 32))->assertNoContent();

    Mail::assertQueued(ActiveSetChanged::class, fn (ActiveSetChanged $mail): bool => $mail->hasTo($firstOwner->email));
    Mail::assertQueued(ActiveSetChanged::class, fn (ActiveSetChanged $mail): bool => $mail->hasTo($secondOwner->email));
});

it('should not notify anyone when the active set did not change', function () {
    Mail::fake();
    $owner = User::factory()->create();
    $delegate = Delegate::factory()->claimed($owner)->create();
    Cache::forever(NotifyActiveSetChanges::ACTIVE_SET_CACHE_KEY, ['round' => 508115, 'addresses' => [$delegate->address]]);

    sendWebhook(roundPayload([$delegate->address => 100]), substr(ROUND_WEBHOOK_TOKEN, 0, 32))->assertNoContent();

    expect($owner->notifications)->toBeEmpty();
    Mail::assertNothingQueued();
});

it('should not notify owners that turned active set changes off or never verified their email', function (User $owner) {
    Mail::fake();
    $delegate = Delegate::factory()->claimed($owner)->create();
    Cache::forever(NotifyActiveSetChanges::ACTIVE_SET_CACHE_KEY, ['round' => 508115, 'addresses' => []]);

    sendWebhook(roundPayload([$delegate->address => 100]), substr(ROUND_WEBHOOK_TOKEN, 0, 32))->assertNoContent();

    expect($owner->notifications)->toBeEmpty();
    Mail::assertNothingQueued();
})->with([
    'turned off' => fn () => User::factory()->create(['notify_active_set_changes' => false]),
    'unverified' => fn () => User::factory()->unverified()->create(),
]);

it('should only count the delegates with the most votes up to the active delegate count', function () {
    Mail::fake();
    $owner = User::factory()->create();
    $top = Delegate::factory()->create();
    $standby = Delegate::factory()->claimed($owner)->create();
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 1);
    Cache::forever(NotifyActiveSetChanges::ACTIVE_SET_CACHE_KEY, ['round' => 508115, 'addresses' => []]);

    sendWebhook(roundPayload([$standby->address => 99, $top->address => 1000]), substr(ROUND_WEBHOOK_TOKEN, 0, 32))->assertNoContent();

    expect(Cache::get(NotifyActiveSetChanges::ACTIVE_SET_CACHE_KEY))->toBe(['round' => 508116, 'addresses' => [$top->address]]);
    Mail::assertNothingQueued();
});

it('should only notify the net change since the last round seen after missed rounds', function () {
    Mail::fake();
    $owner = User::factory()->create();
    $joining = Delegate::factory()->claimed($owner)->create(['username' => 'joining']);
    $leaving = Delegate::factory()->claimed($owner)->create(['username' => 'leaving']);
    Cache::forever(NotifyActiveSetChanges::ACTIVE_SET_CACHE_KEY, ['round' => 508110, 'addresses' => [$leaving->address]]);

    sendWebhook(roundPayload([$joining->address => 100]), substr(ROUND_WEBHOOK_TOKEN, 0, 32))->assertNoContent();

    expect(Cache::get(NotifyActiveSetChanges::ACTIVE_SET_CACHE_KEY))->toBe(['round' => 508116, 'addresses' => [$joining->address]]);
    Mail::assertQueued(ActiveSetChanged::class, fn (ActiveSetChanged $mail): bool => $mail->joined->modelKeys() === [$joining->id]
        && $mail->left->modelKeys() === [$leaving->id]);
});

it('should ignore a round that is not newer than the last round seen', function (int $round) {
    Mail::fake();
    $owner = User::factory()->create();
    $delegate = Delegate::factory()->claimed($owner)->create();
    Cache::forever(NotifyActiveSetChanges::ACTIVE_SET_CACHE_KEY, ['round' => 508116, 'addresses' => []]);

    sendWebhook(roundPayload([$delegate->address => 100], $round), substr(ROUND_WEBHOOK_TOKEN, 0, 32))->assertNoContent();

    expect(Cache::get(NotifyActiveSetChanges::ACTIVE_SET_CACHE_KEY))->toBe(['round' => 508116, 'addresses' => []])
        ->and($owner->notifications)->toBeEmpty();
    Mail::assertNothingQueued();
})->with([
    'repeated' => 508116,
    'late' => 508115,
]);

it('should require the delegates of the round', function () {
    sendWebhook(['event' => 'round.created', 'data' => []], substr(ROUND_WEBHOOK_TOKEN, 0, 32))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['data' => 'The data field is required.']);

    expect(Cache::has(NotifyActiveSetChanges::ACTIVE_SET_CACHE_KEY))->toBeFalse();
});

it('should require the address, vote balance and round of every delegate', function () {
    $payload = ['event' => 'round.created', 'data' => [['attributes' => ['attributes' => ['delegate' => ['voteBalance' => '1.5']]]]]];

    sendWebhook($payload, substr(ROUND_WEBHOOK_TOKEN, 0, 32))
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'data.0.address' => 'The data.0.address field is required.',
            'data.0.attributes.attributes.delegate.voteBalance' => 'The data.0.attributes.attributes.delegate.voteBalance field format is invalid.',
            'data.0.attributes.attributes.delegate.round' => 'The data.0.attributes.attributes.delegate.round field is required.',
        ]);
});
