<?php

declare(strict_types=1);

use App\Actions\Delegates\NotifyActiveSetChanges;
use App\Enums\DelegateStatus;
use App\Enums\NotificationKind;
use App\Mail\ActiveSetChanged;
use App\Mail\MissedBlock;
use App\Models\Delegate;
use App\Models\User;
use App\Networks\Network;
use App\Notifications\ActiveSetChangedNotification;
use App\Notifications\DelegateUnclaimedAfterResigning;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\Fixtures\TestDelegate;

const REGISTERED_WEBHOOK_TOKEN = 'a95da8109fdf0217f2738201e2bbf3b8a8ddf59b2a87eee8071a851b3bc85594';
const RESIGNED_WEBHOOK_TOKEN = '5281a1f95dd6d6d794b34b7e9ab82db3227e2f43f0bfab77eda86dc92ace7ba4';
const ROUND_WEBHOOK_TOKEN = 'c0f5b3e2a1d4978e6b5a4c3d2e1f0a9b8c7d6e5f4a3b2c1d0e9f8a7b6c5d4e3f';
const MISSED_WEBHOOK_TOKEN = '7e3c9a1f5b2d8e4c6a0f9b3d7e1c5a2f8b4d0e6c9a3f7b1d5e2c8a4f0b6d9e3c';

beforeEach(function () {
    config([
        'services.ark.webhook_tokens.delegate_registered' => REGISTERED_WEBHOOK_TOKEN,
        'services.ark.webhook_tokens.delegate_resigned' => RESIGNED_WEBHOOK_TOKEN,
        'services.ark.webhook_tokens.round_created' => ROUND_WEBHOOK_TOKEN,
        'services.ark.webhook_tokens.block_missed' => MISSED_WEBHOOK_TOKEN,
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
 * @param  array<string, int>  $lastForgedHeights  Keyed by delegate address, left out for a delegate that never forged.
 * @return array{timestamp: int, data: list<array<string, mixed>>, event: string}
 */
function roundPayload(array $voteBalances, int $round = 508116, array $lastForgedHeights = []): array
{
    return [
        'timestamp' => 1793876272514,
        'data' => array_map(fn (string $address, int $voteBalance): array => [
            'address' => $address,
            'attributes' => ['attributes' => ['delegate' => [
                'voteBalance' => (string) $voteBalance,
                'round' => $round,
                ...(isset($lastForgedHeights[$address]) ? ['lastBlock' => ['height' => $lastForgedHeights[$address]]] : []),
            ]]],
        ], array_keys($voteBalances), $voteBalances),
        'event' => 'round.created',
    ];
}

/**
 * @return array{timestamp: int, data: array<string, mixed>, event: string}
 */
function missedBlockPayload(Delegate $delegate, int $height): array
{
    return [
        'timestamp' => 1794497440000,
        'data' => [
            'delegate' => ['username' => $delegate->username, 'publicKey' => $delegate->public_key, 'address' => $delegate->address],
            'round' => 1243,
            'slot' => 38049048,
            'height' => $height,
        ],
        'event' => 'block.missed',
    ];
}

/**
 * The type and message of every notification center entry of the user, oldest first.
 *
 * @return list<array{0: string, 1: string}>
 */
function centerMessages(User $user): array
{
    return $user->centerNotifications()->reorder()->oldest()->get()->map(fn ($notification) => [$notification->type, $notification->data['message']])->all();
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
    'missed block token' => ['delegate.registered', substr(MISSED_WEBHOOK_TOKEN, 0, 32)],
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
    Notification::fake();
    $owner = User::factory()->create();
    $delegate = Delegate::factory()->claimed($owner)->create();

    sendWebhook(roundPayload([$delegate->address => 100]), substr(ROUND_WEBHOOK_TOKEN, 0, 32))->assertNoContent();

    expect(Cache::get(NotifyActiveSetChanges::ACTIVE_SET_CACHE_KEY))->toBe(['round' => 508116, 'addresses' => [$delegate->address]])
        ->and($owner->notifications)->toBeEmpty();
    Notification::assertNothingSent();
});

it('should notify the owners of delegates that joined or left the active set', function () {
    Notification::fake();
    $owner = User::factory()->create();
    $staying = Delegate::factory()->claimed($owner)->create(['username' => 'staying']);
    $joining = Delegate::factory()->claimed($owner)->create(['username' => 'joining']);
    $leaving = Delegate::factory()->claimed($owner)->create(['username' => 'leaving']);
    Cache::forever(NotifyActiveSetChanges::ACTIVE_SET_CACHE_KEY, ['round' => 508115, 'addresses' => [$staying->address, $leaving->address]]);

    sendWebhook(roundPayload([$staying->address => 200, $joining->address => 100]), substr(ROUND_WEBHOOK_TOKEN, 0, 32))->assertNoContent();

    expect(Cache::get(NotifyActiveSetChanges::ACTIVE_SET_CACHE_KEY))->toBe(['round' => 508116, 'addresses' => [$staying->address, $joining->address]]);
    Notification::assertSentToTimes($owner, ActiveSetChangedNotification::class, 1);
    Notification::assertSentTo($owner, fn (ActiveSetChangedNotification $notification, array $channels): bool => $channels === ['database']
        && $notification->round === 508116
        && $notification->joined->modelKeys() === [$joining->id]
        && $notification->left->modelKeys() === [$leaving->id]);
    expect(sentNotificationMails()->contains(fn (Mailable $mail): bool => $mail instanceof ActiveSetChanged
        && $mail->hasTo($owner->email)
        && $mail->delegate->is($joining)
        && $mail->hasJoined === true
        && $mail->rank === 2))->toBeTrue();
    expect(sentNotificationMails()->contains(fn (Mailable $mail): bool => $mail instanceof ActiveSetChanged
        && $mail->hasTo($owner->email)
        && $mail->delegate->is($leaving)
        && $mail->hasJoined === false))->toBeTrue();
});

it('should list an active set change in the owner\'s notification center', function () {
    $owner = User::factory()->create();
    $joining = Delegate::factory()->claimed($owner)->create(['username' => 'joining']);
    $leaving = Delegate::factory()->claimed($owner)->create(['username' => 'leaving']);
    Cache::forever(NotifyActiveSetChanges::ACTIVE_SET_CACHE_KEY, ['round' => 508115, 'addresses' => [$leaving->address]]);

    sendWebhook(roundPayload([$joining->address => 100]), substr(ROUND_WEBHOOK_TOKEN, 0, 32))->assertNoContent();

    expect(centerMessages($owner))->toBe([
        [NotificationKind::DelegateLeftActiveSet->value, 'joining joined and leaving left the active set in round 508,116.'],
    ]);
});

it('should send one email per delegate to an owner whose delegates changed together', function () {
    Notification::fake();
    $owner = User::factory()->create();
    $first = Delegate::factory()->claimed($owner)->create(['username' => 'alpha']);
    $second = Delegate::factory()->claimed($owner)->create(['username' => 'bravo']);
    Cache::forever(NotifyActiveSetChanges::ACTIVE_SET_CACHE_KEY, ['round' => 508115, 'addresses' => []]);

    sendWebhook(roundPayload([$second->address => 200, $first->address => 100]), substr(ROUND_WEBHOOK_TOKEN, 0, 32))->assertNoContent();

    expect(sentNotificationMails())->toHaveCount(2);
    expect(sentNotificationMails()->contains(fn (Mailable $mail): bool => $mail instanceof ActiveSetChanged
        && $mail->delegate->is($first) && $mail->hasJoined === true))->toBeTrue();
    expect(sentNotificationMails()->contains(fn (Mailable $mail): bool => $mail instanceof ActiveSetChanged
        && $mail->delegate->is($second) && $mail->hasJoined === true))->toBeTrue();
});

it('should notify every owner of a delegate that changed', function () {
    Notification::fake();
    [$firstOwner, $secondOwner] = User::factory()->count(2)->create();
    $delegate = Delegate::factory()->claimed($firstOwner)->create();
    $delegate->users()->attach($secondOwner);
    Cache::forever(NotifyActiveSetChanges::ACTIVE_SET_CACHE_KEY, ['round' => 508115, 'addresses' => []]);

    sendWebhook(roundPayload([$delegate->address => 100]), substr(ROUND_WEBHOOK_TOKEN, 0, 32))->assertNoContent();

    expect(sentNotificationMails()->contains(fn (Mailable $mail): bool => $mail instanceof ActiveSetChanged
        && $mail->hasTo($firstOwner->email)))->toBeTrue();
    expect(sentNotificationMails()->contains(fn (Mailable $mail): bool => $mail instanceof ActiveSetChanged
        && $mail->hasTo($secondOwner->email)))->toBeTrue();
});

it('should not notify anyone when the active set did not change', function () {
    Notification::fake();
    $owner = User::factory()->create();
    $delegate = Delegate::factory()->claimed($owner)->create();
    Cache::forever(NotifyActiveSetChanges::ACTIVE_SET_CACHE_KEY, ['round' => 508115, 'addresses' => [$delegate->address]]);

    sendWebhook(roundPayload([$delegate->address => 100]), substr(ROUND_WEBHOOK_TOKEN, 0, 32))->assertNoContent();

    expect($owner->notifications)->toBeEmpty();
    Notification::assertNothingSent();
});

it('should not notify owners that turned active set changes off or never verified their email', function (User $owner) {
    Notification::fake();
    $delegate = Delegate::factory()->claimed($owner)->create();
    Cache::forever(NotifyActiveSetChanges::ACTIVE_SET_CACHE_KEY, ['round' => 508115, 'addresses' => []]);

    sendWebhook(roundPayload([$delegate->address => 100]), substr(ROUND_WEBHOOK_TOKEN, 0, 32))->assertNoContent();

    expect($owner->notifications)->toBeEmpty();
    Notification::assertNothingSent();
})->with([
    'turned off' => fn () => User::factory()->create(['notify_active_set_changes' => false]),
    'unverified' => fn () => User::factory()->unverified()->create(),
]);

it('should not notify the owners of a resigned delegate that left the active set', function () {
    Notification::fake();
    $owner = User::factory()->create();
    $resigned = Delegate::factory()->claimed($owner)->resigned()->create();
    $other = Delegate::factory()->create();
    Cache::forever(NotifyActiveSetChanges::ACTIVE_SET_CACHE_KEY, ['round' => 508115, 'addresses' => [$resigned->address]]);

    sendWebhook(roundPayload([$other->address => 100]), substr(ROUND_WEBHOOK_TOKEN, 0, 32))->assertNoContent();

    Notification::assertNothingSent();
});

it('should only count the delegates with the most votes up to the active delegate count', function () {
    Notification::fake();
    $owner = User::factory()->create();
    $top = Delegate::factory()->create();
    $standby = Delegate::factory()->claimed($owner)->create();
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 1);
    Cache::forever(NotifyActiveSetChanges::ACTIVE_SET_CACHE_KEY, ['round' => 508115, 'addresses' => []]);

    sendWebhook(roundPayload([$standby->address => 99, $top->address => 1000]), substr(ROUND_WEBHOOK_TOKEN, 0, 32))->assertNoContent();

    expect(Cache::get(NotifyActiveSetChanges::ACTIVE_SET_CACHE_KEY))->toBe(['round' => 508116, 'addresses' => [$top->address]]);
    Notification::assertNothingSent();
});

it('should only notify the net change since the last round seen after missed rounds', function () {
    Notification::fake();
    $owner = User::factory()->create();
    $joining = Delegate::factory()->claimed($owner)->create(['username' => 'joining']);
    $leaving = Delegate::factory()->claimed($owner)->create(['username' => 'leaving']);
    Cache::forever(NotifyActiveSetChanges::ACTIVE_SET_CACHE_KEY, ['round' => 508110, 'addresses' => [$leaving->address]]);

    sendWebhook(roundPayload([$joining->address => 100]), substr(ROUND_WEBHOOK_TOKEN, 0, 32))->assertNoContent();

    expect(Cache::get(NotifyActiveSetChanges::ACTIVE_SET_CACHE_KEY))->toBe(['round' => 508116, 'addresses' => [$joining->address]]);
    expect(sentNotificationMails()->contains(fn (Mailable $mail): bool => $mail instanceof ActiveSetChanged
        && $mail->delegate->is($joining) && $mail->hasJoined === true))->toBeTrue();
    expect(sentNotificationMails()->contains(fn (Mailable $mail): bool => $mail instanceof ActiveSetChanged
        && $mail->delegate->is($leaving) && $mail->hasJoined === false))->toBeTrue();
});

it('should ignore a round that is not newer than the last round seen', function (int $round) {
    Notification::fake();
    $owner = User::factory()->create();
    $delegate = Delegate::factory()->claimed($owner)->create();
    Cache::forever(NotifyActiveSetChanges::ACTIVE_SET_CACHE_KEY, ['round' => 508116, 'addresses' => []]);

    sendWebhook(roundPayload([$delegate->address => 100], $round), substr(ROUND_WEBHOOK_TOKEN, 0, 32))->assertNoContent();

    expect(Cache::get(NotifyActiveSetChanges::ACTIVE_SET_CACHE_KEY))->toBe(['round' => 508116, 'addresses' => []])
        ->and($owner->notifications)->toBeEmpty();
    Notification::assertNothingSent();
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
    $payload = ['event' => 'round.created', 'data' => [['attributes' => ['attributes' => ['delegate' => ['voteBalance' => '1.5', 'lastBlock' => ['height' => 'latest']]]]]]];

    sendWebhook($payload, substr(ROUND_WEBHOOK_TOKEN, 0, 32))
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'data.0.address' => 'The data.0.address field is required.',
            'data.0.attributes.attributes.delegate.voteBalance' => 'The data.0.attributes.attributes.delegate.voteBalance field format is invalid.',
            'data.0.attributes.attributes.delegate.round' => 'The data.0.attributes.attributes.delegate.round field is required.',
            'data.0.attributes.attributes.delegate.lastBlock.height' => 'The data.0.attributes.attributes.delegate.lastBlock.height field must be an integer.',
        ]);
});

it('should notify the owners when a delegate misses its first block in a row', function () {
    $owner = User::factory()->create(['notify_missed_blocks' => true]);
    $delegate = Delegate::factory()->claimed($owner)->create(['username' => 'nova_node']);

    sendWebhook(missedBlockPayload($delegate, 63247), substr(MISSED_WEBHOOK_TOKEN, 0, 32))->assertNoContent();

    expect(centerMessages($owner))->toBe([
        [NotificationKind::MissedBlock->value, 'nova_node missed a block at height 63,247. Check that the node is online and synced.'],
    ])
        ->and($delegate->fresh())
        ->missed_blocks->toBe(1)
        ->missed_block_height->toBe(63247);
});

it('should not notify the owners again while the delegate keeps missing blocks', function () {
    $owner = User::factory()->create(['notify_missed_blocks' => true]);
    $delegate = Delegate::factory()->claimed($owner)->create();
    $delegate->forceFill(['missed_blocks' => 2, 'missed_block_height' => 63247])->save();

    sendWebhook(missedBlockPayload($delegate, 63298), substr(MISSED_WEBHOOK_TOKEN, 0, 32))->assertNoContent();

    expect($owner->notifications)->toBeEmpty()
        ->and($delegate->fresh())
        ->missed_blocks->toBe(3)
        ->missed_block_height->toBe(63298);
});

it('should ignore a missed block that is not newer than the latest one counted', function (int $height) {
    $owner = User::factory()->create(['notify_missed_blocks' => true]);
    $delegate = Delegate::factory()->claimed($owner)->create();
    $delegate->forceFill(['missed_blocks' => 0, 'missed_block_height' => 63247])->save();

    sendWebhook(missedBlockPayload($delegate, $height), substr(MISSED_WEBHOOK_TOKEN, 0, 32))->assertNoContent();

    expect($owner->notifications)->toBeEmpty()
        ->and($delegate->fresh())
        ->missed_blocks->toBe(0)
        ->missed_block_height->toBe(63247);
})->with([
    'repeated' => 63247,
    'late' => 63196,
]);

it('should ignore a missed block of an unknown delegate', function () {
    $unknown = Delegate::factory()->make();

    sendWebhook(missedBlockPayload($unknown, 63247), substr(MISSED_WEBHOOK_TOKEN, 0, 32))->assertNoContent();

    expect(Delegate::count())->toBe(0);
});

it('should not notify owners that turned missed blocks off or never verified their email', function (User $owner) {
    $delegate = Delegate::factory()->claimed($owner)->create();

    sendWebhook(missedBlockPayload($delegate, 63247), substr(MISSED_WEBHOOK_TOKEN, 0, 32))->assertNoContent();
    sendWebhook(roundPayload([$delegate->address => 100], lastForgedHeights: [$delegate->address => 63298]), substr(ROUND_WEBHOOK_TOKEN, 0, 32))->assertNoContent();

    expect($owner->notifications)->toBeEmpty()
        ->and($delegate->fresh()->missed_blocks)->toBe(0);
})->with([
    'turned off' => fn () => User::factory()->create(['notify_missed_blocks' => false]),
    'unverified' => fn () => User::factory()->unverified()->create(['notify_missed_blocks' => true]),
]);

it('should not notify the owners of a resigned delegate that missed a block', function () {
    Mail::fake();
    $owner = User::factory()->create(['notify_missed_blocks' => true]);
    $delegate = Delegate::factory()->claimed($owner)->resigned()->create();

    sendWebhook(missedBlockPayload($delegate, 63247), substr(MISSED_WEBHOOK_TOKEN, 0, 32))->assertNoContent();

    expect($owner->notifications)->toBeEmpty();
    Mail::assertNothingQueued();
});

it('should notify the owners once a delegate forges again after missing blocks', function () {
    $owner = User::factory()->create(['notify_missed_blocks' => true]);
    $delegate = Delegate::factory()->claimed($owner)->create(['username' => 'nova_node']);
    $delegate->forceFill(['missed_blocks' => 3, 'missed_block_height' => 63247])->save();

    sendWebhook(roundPayload([$delegate->address => 100], lastForgedHeights: [$delegate->address => 63298]), substr(ROUND_WEBHOOK_TOKEN, 0, 32))->assertNoContent();

    expect(centerMessages($owner))->toBe([
        [NotificationKind::ForgingResumed->value, 'nova_node is forging again after missing 3 blocks.'],
    ])
        ->and($delegate->fresh())
        ->missed_blocks->toBe(0)
        ->missed_block_height->toBe(63247);
});

it('should not notify the owners while the delegate has not forged since its latest missed block', function (?int $lastForgedHeight) {
    $owner = User::factory()->create(['notify_missed_blocks' => true]);
    $delegate = Delegate::factory()->claimed($owner)->create();
    $delegate->forceFill(['missed_blocks' => 1, 'missed_block_height' => 63247])->save();
    $lastForgedHeights = $lastForgedHeight === null ? [] : [$delegate->address => $lastForgedHeight];

    sendWebhook(roundPayload([$delegate->address => 100], lastForgedHeights: $lastForgedHeights), substr(ROUND_WEBHOOK_TOKEN, 0, 32))->assertNoContent();

    expect($owner->notifications)->toBeEmpty()
        ->and($delegate->fresh()->missed_blocks)->toBe(1);
})->with([
    'forged before it' => 63196,
    'never forged' => null,
]);

it('should notify the first missed block of every run between blocks forged', function () {
    $owner = User::factory()->create(['notify_missed_blocks' => true]);
    $delegate = Delegate::factory()->claimed($owner)->create(['username' => 'nova_node']);
    $token = substr(MISSED_WEBHOOK_TOKEN, 0, 32);
    $roundToken = substr(ROUND_WEBHOOK_TOKEN, 0, 32);

    sendWebhook(missedBlockPayload($delegate, 63247), $token)->assertNoContent();
    $this->travel(1)->second();
    sendWebhook(roundPayload([$delegate->address => 100], 1241, [$delegate->address => 63196]), $roundToken)->assertNoContent();
    sendWebhook(missedBlockPayload($delegate, 63298), $token)->assertNoContent();
    sendWebhook(roundPayload([$delegate->address => 100], 1242, [$delegate->address => 63196]), $roundToken)->assertNoContent();
    sendWebhook(roundPayload([$delegate->address => 100], 1243, [$delegate->address => 63349]), $roundToken)->assertNoContent();
    $this->travel(1)->second();
    sendWebhook(missedBlockPayload($delegate, 63400), $token)->assertNoContent();

    expect(centerMessages($owner))->toBe([
        [NotificationKind::MissedBlock->value, 'nova_node missed a block at height 63,247. Check that the node is online and synced.'],
        [NotificationKind::ForgingResumed->value, 'nova_node is forging again after missing 2 blocks.'],
        [NotificationKind::MissedBlock->value, 'nova_node missed a block at height 63,400. Check that the node is online and synced.'],
    ]);
});

it('should require the delegate and height of a missed block', function () {
    sendWebhook(['event' => 'block.missed', 'data' => ['delegate' => ['publicKey' => 'not-a-public-key'], 'height' => 0]], substr(MISSED_WEBHOOK_TOKEN, 0, 32))
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'data.delegate.publicKey' => 'The data.delegate.public key field format is invalid.',
            'data.height' => 'The data.height field must be at least 1.',
        ]);

    sendWebhook(['event' => 'block.missed', 'data' => []], substr(MISSED_WEBHOOK_TOKEN, 0, 32))
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'data.delegate.publicKey' => 'The data.delegate.public key field is required.',
            'data.height' => 'The data.height field is required.',
        ]);
});

it('should only list an active set change in the notification center for owners who turned emails off', function () {
    Notification::fake();
    $owner = User::factory()->create(['notify_by_email' => false]);
    $joining = Delegate::factory()->claimed($owner)->create();
    Cache::forever(NotifyActiveSetChanges::ACTIVE_SET_CACHE_KEY, ['round' => 508115, 'addresses' => []]);

    sendWebhook(roundPayload([$joining->address => 100]), substr(ROUND_WEBHOOK_TOKEN, 0, 32))->assertNoContent();

    Notification::assertSentToTimes($owner, ActiveSetChangedNotification::class, 1);
    expect(sentNotificationMails())->toBeEmpty();
});

it('should only email a missed block to owners who keep emails on', function () {
    Mail::fake();
    $emailed = User::factory()->create(['notify_missed_blocks' => true]);
    $notEmailed = User::factory()->create(['notify_missed_blocks' => true, 'notify_by_email' => false]);
    $delegate = Delegate::factory()->claimed($emailed)->create(['username' => 'nova_node']);
    $delegate->users()->attach($notEmailed);

    sendWebhook(missedBlockPayload($delegate, 63247), substr(MISSED_WEBHOOK_TOKEN, 0, 32))->assertNoContent();

    Mail::assertQueuedCount(1);
    Mail::assertQueued(MissedBlock::class, fn (MissedBlock $mail): bool => $mail->hasTo($emailed->email));
    expect(centerMessages($notEmailed))->toHaveCount(1);
});
