<?php

declare(strict_types=1);

use App\Jobs\SyncDelegates;
use App\Models\Delegate;
use App\Models\User;
use App\Notifications\DelegateUnclaimedAfterResigning;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\Fixtures\TestDelegate;

/**
 * @param  list<array<string, mixed>>  $delegates
 * @return array{meta: array{next: string|null}, data: list<array<string, mixed>>}
 */
function delegatesPage(array $delegates, ?string $next = null): array
{
    return [
        'meta' => ['next' => $next],
        'data' => $delegates,
    ];
}

/**
 * @return array<string, PromiseInterface>
 */
function nodeConfiguration(int $activeDelegates = 51): array
{
    return [
        'https://api.ark.io/api/node/configuration' => Http::response([
            'data' => ['constants' => ['activeDelegates' => $activeDelegates]],
        ]),
    ];
}

/**
 * @return array{username: string, address: string, publicKey: string, rank?: int, isResigned: bool}
 */
function apiDelegate(TestDelegate $delegate, ?int $rank, bool $isResigned = false): array
{
    $delegate = [
        'username' => $delegate->username(),
        'address' => $delegate->address(),
        'publicKey' => $delegate->publicKey(),
        'isResigned' => $isResigned,
    ];

    if ($rank !== null) {
        $delegate['rank'] = $rank;
    }

    return $delegate;
}

it('should store delegates from every page', function () {
    Http::preventStrayRequests();
    Http::fake([
        ...nodeConfiguration(),
        'https://api.ark.io/api/delegates?page=1&limit=100' => Http::response(delegatesPage(
            [apiDelegate(TestDelegate::Alpha, 1), apiDelegate(TestDelegate::Bravo, 2)],
            next: '/delegates?limit=100&page=2',
        )),
        'https://api.ark.io/api/delegates?page=2&limit=100' => Http::response(delegatesPage(
            [apiDelegate(TestDelegate::Charlie, 3)],
        )),
    ]);

    SyncDelegates::dispatchSync();

    expect(Delegate::count())->toBe(3);
    $this->assertDatabaseHas('delegates', [
        'username' => TestDelegate::Alpha->username(),
        'address' => TestDelegate::Alpha->address(),
        'public_key' => TestDelegate::Alpha->publicKey(),
        'rank' => 1,
        'is_resigned' => false,
    ]);
    $this->assertDatabaseHas('delegates', ['username' => TestDelegate::Bravo->username(), 'rank' => 2]);
    $this->assertDatabaseHas('delegates', ['username' => TestDelegate::Charlie->username(), 'rank' => 3]);
});

it('should store delegates registered without a username', function () {
    Http::preventStrayRequests();
    $missing = apiDelegate(TestDelegate::Bravo, 2);
    unset($missing['username']);
    Http::fake([
        ...nodeConfiguration(),
        'https://api.ark.io/api/delegates?page=1&limit=100' => Http::response(delegatesPage([
            apiDelegate(TestDelegate::Alpha, 1),
            $missing,
            [...apiDelegate(TestDelegate::Charlie, 3), 'username' => null],
            [...apiDelegate(TestDelegate::Delta, 4), 'username' => ''],
            [...apiDelegate(TestDelegate::Echo, 5), 'username' => '  '],
        ])),
    ]);

    SyncDelegates::dispatchSync();

    $this->assertDatabaseHas('delegates', ['username' => TestDelegate::Alpha->username(), 'rank' => 1]);
    expect(Delegate::query()->whereNull('username')->orderBy('rank')->pluck('address')->all())->toBe([
        TestDelegate::Bravo->address(),
        TestDelegate::Charlie->address(),
        TestDelegate::Delta->address(),
        TestDelegate::Echo->address(),
    ]);
});

it('should store the active delegate count from the network configuration', function () {
    Http::preventStrayRequests();
    Http::fake([
        ...nodeConfiguration(activeDelegates: 53),
        'https://api.ark.io/api/delegates?page=1&limit=100' => Http::response(delegatesPage(
            [apiDelegate(TestDelegate::Alpha, 1)],
        )),
    ]);

    SyncDelegates::dispatchSync();

    expect(Cache::get(Delegate::ACTIVE_COUNT_CACHE_KEY))->toBe(53);
});

it('should store resigned delegates without a rank', function () {
    Http::preventStrayRequests();
    Http::fake([
        ...nodeConfiguration(),
        'https://api.ark.io/api/delegates?page=1&limit=100' => Http::response(delegatesPage(
            [apiDelegate(TestDelegate::Alpha, null, isResigned: true)],
        )),
    ]);

    SyncDelegates::dispatchSync();

    $this->assertDatabaseHas('delegates', [
        'username' => TestDelegate::Alpha->username(),
        'rank' => null,
        'is_resigned' => true,
    ]);
});

it('should update existing delegates instead of duplicating them', function () {
    $delegate = Delegate::factory()->create([
        'username' => TestDelegate::Alpha->username(),
        'address' => TestDelegate::Alpha->address(),
        'public_key' => TestDelegate::Alpha->publicKey(),
        'rank' => 1,
    ]);

    Http::preventStrayRequests();
    Http::fake([
        ...nodeConfiguration(),
        'https://api.ark.io/api/delegates?page=1&limit=100' => Http::response(delegatesPage(
            [apiDelegate(TestDelegate::Alpha, null, isResigned: true)],
        )),
    ]);

    SyncDelegates::dispatchSync();

    expect(Delegate::count())->toBe(1);
    expect($delegate->fresh())
        ->rank->toBeNull()
        ->is_resigned->toBeTrue();
});

it('should store a delegate once when it appears on more than one page', function () {
    Http::preventStrayRequests();
    Http::fake([
        ...nodeConfiguration(),
        'https://api.ark.io/api/delegates?page=1&limit=100' => Http::response(delegatesPage(
            [apiDelegate(TestDelegate::Alpha, 1), apiDelegate(TestDelegate::Bravo, 2)],
            next: '/delegates?limit=100&page=2',
        )),
        'https://api.ark.io/api/delegates?page=2&limit=100' => Http::response(delegatesPage(
            [apiDelegate(TestDelegate::Alpha, 3)],
        )),
    ]);

    SyncDelegates::dispatchSync();

    expect(Delegate::count())->toBe(2);
    $this->assertDatabaseHas('delegates', ['username' => TestDelegate::Alpha->username(), 'rank' => 3]);
});

it('should keep delegates that are no longer returned by the network', function () {
    $delegate = Delegate::factory()->create();

    Http::preventStrayRequests();
    Http::fake([
        ...nodeConfiguration(),
        'https://api.ark.io/api/delegates?page=1&limit=100' => Http::response(delegatesPage(
            [apiDelegate(TestDelegate::Alpha, 1)],
        )),
    ]);

    SyncDelegates::dispatchSync();

    $this->assertModelExists($delegate);
});

it('should leave existing delegates untouched when a page fails to load', function () {
    $delegate = Delegate::factory()->create(['rank' => 5]);
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 51);

    Sleep::fake();
    Http::preventStrayRequests();
    Http::fake([
        ...nodeConfiguration(activeDelegates: 53),
        'https://api.ark.io/api/delegates?page=1&limit=100' => Http::response(delegatesPage(
            [apiDelegate(TestDelegate::Alpha, 1)],
            next: '/delegates?limit=100&page=2',
        )),
        'https://api.ark.io/api/delegates?page=2&limit=100' => Http::response(status: 500),
    ]);

    expect(fn () => SyncDelegates::dispatchSync())->toThrow(RequestException::class);

    expect(Delegate::count())->toBe(1);
    expect($delegate->fresh()->rank)->toBe(5);
    expect(Cache::get(Delegate::ACTIVE_COUNT_CACHE_KEY))->toBe(51);
});

it('should store validators from a network that spells its fields differently', function () {
    config()->set('services.ark.validators_endpoint', 'validators');

    Http::preventStrayRequests();
    Http::fake([
        'https://api.ark.io/api/node/configuration' => Http::response([
            'data' => ['constants' => ['roundValidators' => 53]],
        ]),
        'https://api.ark.io/api/validators?page=1&limit=100' => Http::response(delegatesPage([
            ['address' => TestDelegate::Alpha->mainsailAddress(), 'publicKey' => TestDelegate::Alpha->publicKey(), 'attributes' => ['username' => TestDelegate::Alpha->username(), 'validatorRank' => 1, 'validatorResigned' => false]],
            ['address' => TestDelegate::Bravo->mainsailAddress(), 'publicKey' => TestDelegate::Bravo->publicKey(), 'attributes' => ['username' => TestDelegate::Bravo->username(), 'validatorResigned' => true]],
        ])),
    ]);

    SyncDelegates::dispatchSync();

    expect(Cache::get(Delegate::ACTIVE_COUNT_CACHE_KEY))->toBe(53);
    $this->assertDatabaseHas('delegates', [
        'username' => TestDelegate::Alpha->username(),
        'address' => TestDelegate::Alpha->mainsailAddress(),
        'rank' => 1,
        'is_resigned' => false,
    ]);
    $this->assertDatabaseHas('delegates', ['username' => TestDelegate::Bravo->username(), 'rank' => null, 'is_resigned' => true]);
});

it('should keep the stored active set when the node reports none', function () {
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 51);

    Http::preventStrayRequests();
    Http::fake([
        'https://api.ark.io/api/node/configuration' => Http::response(['data' => ['constants' => []]]),
    ]);

    expect(fn () => SyncDelegates::dispatchSync())->toThrow(UnexpectedValueException::class);

    expect(Cache::get(Delegate::ACTIVE_COUNT_CACHE_KEY))->toBe(51)
        ->and(Delegate::count())->toBe(0);
});

it('should be scheduled to run hourly', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn (Event $event): bool => $event->description === SyncDelegates::class);

    expect($event?->expression)->toBe('0 * * * *');
});

it('should unclaim delegates that resigned since the last sync and notify their owners', function () {
    Http::preventStrayRequests();
    $owner = User::factory()->create();
    $resigning = Delegate::factory()->claimed($owner)->create(['username' => TestDelegate::Alpha->username(), 'address' => TestDelegate::Alpha->address()]);
    $staying = Delegate::factory()->claimed($owner)->create(['username' => TestDelegate::Bravo->username(), 'address' => TestDelegate::Bravo->address()]);
    Http::fake([
        ...nodeConfiguration(),
        'https://api.ark.io/api/delegates?page=1&limit=100' => Http::response(delegatesPage(
            [apiDelegate(TestDelegate::Alpha, null, isResigned: true), apiDelegate(TestDelegate::Bravo, 1)],
        )),
    ]);

    SyncDelegates::dispatchSync();

    expect($owner->delegates->modelKeys())->toBe([$staying->id])
        ->and($resigning->fresh()->isClaimed())->toBeFalse()
        ->and($owner->unreadNotifications->sole())
        ->type->toBe(DelegateUnclaimedAfterResigning::class)
        ->data->toBe(['username' => TestDelegate::Alpha->username(), 'address' => TestDelegate::Alpha->address()]);
});
