<?php

declare(strict_types=1);

use App\Enums\NotificationKind;
use App\Jobs\TrackMissedBlocks;
use App\Models\Delegate;
use App\Models\User;
use App\Notifications\CenterNotification;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

/**
 * Fake a chain of three active delegates at the given height, so every round
 * is three blocks long.
 */
function fakeChainHeight(int $height): void
{
    Http::preventStrayRequests();
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 3);

    Http::fake(['api.ark.io/api/blocks/last' => Http::response(['data' => ['height' => $height]])]);
}

/**
 * Fake a round with blocks eight seconds apart, after the last block of the
 * round before.
 *
 * @param  list<Delegate>  $delegates  the delegates forging the round
 * @param  list<Delegate|null>  $slots  the delegate forging each slot of the round in turn, or null when the slot stays empty
 */
function fakeRound(int $round, array $delegates, array $slots, ?Delegate $previousForger = null): void
{
    $firstHeight = ($round - 1) * 3 + 1;
    $blocks = [['height' => $firstHeight - 1, 'generator' => ['publicKey' => $previousForger?->public_key], 'timestamp' => ['epoch' => 0]]];

    foreach ($slots as $slot => $forger) {
        if ($forger !== null) {
            $blocks[] = ['height' => $firstHeight + count($blocks) - 1, 'generator' => ['publicKey' => $forger->public_key], 'timestamp' => ['epoch' => ($slot + 1) * 8]];
        }
    }

    Http::fake([
        "api.ark.io/api/rounds/{$round}/delegates" => Http::response([
            'data' => array_map(fn (Delegate $delegate): array => ['publicKey' => $delegate->public_key, 'votes' => '0'], $delegates),
        ]),
        'api.ark.io/api/blocks?height.from='.($firstHeight - 1).'&height.to='.($firstHeight + 2).'&limit=100' => Http::response([
            'data' => array_reverse($blocks),
        ]),
    ]);
}

it('should tell the owners when a delegate misses its first block', function () {
    fakeChainHeight(30);
    $owner = User::factory()->create(['notify_missed_blocks' => true]);
    $missing = Delegate::factory()->claimed($owner)->create(['username' => 'nova_node']);
    $forging = Delegate::factory()->create();
    fakeRound(10, [$missing, $forging], [$forging, null, $forging]);
    Notification::fake();

    TrackMissedBlocks::dispatchSync();

    Notification::assertSentTo($owner, CenterNotification::class, fn (CenterNotification $notification): bool => $notification->kind === NotificationKind::MissedBlock
        && $notification->message === 'nova_node missed a block at height 29. Check that the node is online and synced.');
    expect($missing->fresh()->missed_blocks)->toBe(1)
        ->and($forging->fresh()->missed_blocks)->toBe(0)
        ->and(Cache::get(TrackMissedBlocks::LAST_ROUND_CACHE_KEY))->toBe(10);
});

it('should hand out the empty slots in turn when several delegates miss the round', function () {
    fakeChainHeight(30);
    $owner = User::factory()->create(['notify_missed_blocks' => true]);
    $first = Delegate::factory()->claimed($owner)->create(['username' => 'first_node']);
    $second = Delegate::factory()->claimed($owner)->create(['username' => 'second_node']);
    $forging = Delegate::factory()->create();
    fakeRound(10, [$first, $second, $forging], [$forging, null, $forging, null, $forging]);
    Notification::fake();

    TrackMissedBlocks::dispatchSync();

    Notification::assertSentTo($owner, CenterNotification::class, fn (CenterNotification $notification): bool => $notification->message === 'first_node missed a block at height 29. Check that the node is online and synced.');
    Notification::assertSentTo($owner, CenterNotification::class, fn (CenterNotification $notification): bool => $notification->message === 'second_node missed a block at height 30. Check that the node is online and synced.');
});

it('should fall back to the first height of the round when no slot stayed empty', function () {
    fakeChainHeight(30);
    $owner = User::factory()->create(['notify_missed_blocks' => true]);
    $missing = Delegate::factory()->claimed($owner)->create(['username' => 'nova_node']);
    $forging = Delegate::factory()->create();
    fakeRound(10, [$missing, $forging], [$forging, $forging, $forging]);
    Notification::fake();

    TrackMissedBlocks::dispatchSync();

    Notification::assertSentTo($owner, CenterNotification::class, fn (CenterNotification $notification): bool => $notification->message === 'nova_node missed a block at height 28. Check that the node is online and synced.');
});

it('should not count a block of the round before as forged in the round', function () {
    fakeChainHeight(30);
    $delegate = Delegate::factory()->create();
    fakeRound(10, [$delegate], [], previousForger: $delegate);

    TrackMissedBlocks::dispatchSync();

    expect($delegate->fresh()->missed_blocks)->toBe(1);
});

it('should not tell the owners again while the delegate keeps missing blocks', function () {
    fakeChainHeight(30);
    $delegate = Delegate::factory()->claimed(User::factory()->create(['notify_missed_blocks' => true]))->create();
    $delegate->forceFill(['missed_blocks' => 2])->save();
    fakeRound(10, [$delegate], []);
    Notification::fake();

    TrackMissedBlocks::dispatchSync();

    Notification::assertNothingSent();
    expect($delegate->fresh()->missed_blocks)->toBe(3);
});

it('should end the streak quietly when a delegate forges again', function () {
    fakeChainHeight(30);
    $delegate = Delegate::factory()->claimed(User::factory()->create(['notify_missed_blocks' => true]))->create();
    $delegate->forceFill(['missed_blocks' => 3])->save();
    fakeRound(10, [$delegate], [$delegate]);
    Notification::fake();

    TrackMissedBlocks::dispatchSync();

    Notification::assertNothingSent();
    expect($delegate->fresh()->missed_blocks)->toBe(0);
});

it('should not tell the owners about a delegate that keeps forging', function () {
    fakeChainHeight(30);
    $delegate = Delegate::factory()->claimed(User::factory()->create(['notify_missed_blocks' => true]))->create();
    fakeRound(10, [$delegate], [$delegate]);
    Notification::fake();

    TrackMissedBlocks::dispatchSync();

    Notification::assertNothingSent();
});

it('should keep track of missed blocks without telling owners who turned the alerts off', function () {
    fakeChainHeight(30);
    $delegate = Delegate::factory()->claimed(User::factory()->create(['notify_missed_blocks' => false]))->create();
    fakeRound(10, [$delegate], []);
    Notification::fake();

    TrackMissedBlocks::dispatchSync();

    Notification::assertNothingSent();
    expect($delegate->fresh()->missed_blocks)->toBe(1);
});

it('should check every round completed since the last run', function () {
    fakeChainHeight(31);
    Cache::forever(TrackMissedBlocks::LAST_ROUND_CACHE_KEY, 8);
    $delegate = Delegate::factory()->create();
    fakeRound(9, [$delegate], []);
    fakeRound(10, [$delegate], []);

    TrackMissedBlocks::dispatchSync();

    expect($delegate->fresh()->missed_blocks)->toBe(2)
        ->and(Cache::get(TrackMissedBlocks::LAST_ROUND_CACHE_KEY))->toBe(10);
});

it('should only check the ten latest rounds after a long pause', function () {
    fakeChainHeight(60);
    Cache::forever(TrackMissedBlocks::LAST_ROUND_CACHE_KEY, 2);
    $delegate = Delegate::factory()->create();
    foreach (range(11, 20) as $round) {
        fakeRound($round, [$delegate], []);
    }

    TrackMissedBlocks::dispatchSync();

    expect($delegate->fresh()->missed_blocks)->toBe(10);
    Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), 'rounds/10/'));
});

it('should not check a round twice', function () {
    fakeChainHeight(32);
    Cache::forever(TrackMissedBlocks::LAST_ROUND_CACHE_KEY, 10);

    TrackMissedBlocks::dispatchSync();

    Http::assertSentCount(1);
});

it('should not check rounds before the active set is known', function () {
    Http::preventStrayRequests();

    expect(fn () => TrackMissedBlocks::dispatchSync())->not->toThrow(Throwable::class);
});

it('should fail when the node reports no chain height', function () {
    Http::preventStrayRequests();
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 3);
    Http::fake(['api.ark.io/api/blocks/last' => Http::response(['data' => []])]);

    expect(fn () => TrackMissedBlocks::dispatchSync())->toThrow(UnexpectedValueException::class);
});

it('should be scheduled to run every five minutes', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn (Event $event): bool => $event->description === TrackMissedBlocks::class);

    expect($event?->expression)->toBe('*/5 * * * *');
});
