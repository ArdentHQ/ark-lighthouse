<?php

declare(strict_types=1);

use App\Data\SignedMessage;
use App\Models\Delegate;
use App\Models\User;
use ArkEcosystem\Crypto\Utils\Message;
use Database\Seeders\DelegateSeeder;
use Illuminate\Support\Facades\Cache;

it('should seed ranked and resigned delegates with an active set', function () {
    $this->seed(DelegateSeeder::class);

    expect(Delegate::query()->whereNotNull('rank')->count())->toBe(60)
        ->and(Delegate::query()->where('is_resigned', true)->count())->toBe(5)
        ->and(Delegate::query()->active()->count())->toBe(51);
});

it('should claim all but 1 in 9 active delegates for the regular user', function () {
    $this->seed(DelegateSeeder::class);

    $user = User::query()->firstWhere('email', 'user@example.com');

    expect($user->delegates()->count())->toBe(45)
        ->and(Delegate::query()->claimed()->count())->toBe(45)
        ->and(Delegate::query()->firstWhere('rank', 1)->users->modelKeys())->toBe([$user->id])
        ->and(Delegate::query()->firstWhere('rank', 3)->isClaimed())->toBeFalse();
});

it('should only mock claims on existing delegates', function () {
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 2);
    Delegate::factory()->create(['rank' => 1]);
    Delegate::factory()->create(['rank' => 2]);
    Delegate::factory()->create(['rank' => 3]);

    $this->seed(DelegateSeeder::class);

    expect(Delegate::query()->whereNotNull('rank')->count())->toBe(3)
        ->and(Delegate::query()->claimed()->pluck('rank')->sort()->values()->all())->toBe([1, 2]);
});

it('should not mock claims once a delegate is claimed', function () {
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 2);
    Delegate::factory()->claimed()->create(['rank' => 1]);
    Delegate::factory()->create(['rank' => 2]);

    $this->seed(DelegateSeeder::class);

    expect(Delegate::query()->claimed()->count())->toBe(1);
});

it('should seed unranked delegates whose claim can be signed with a known passphrase', function () {
    $this->seed(DelegateSeeder::class);

    $delegate = Delegate::query()->where('username', 'signable_one')->sole();
    $signed = Message::sign('ark-claim:signable_one', 'lighthouse signable delegate one')->toJson();

    expect($delegate->address)->toBe('Aa76wJ6bdBdZQbx4Gy1meU22uPrxQ1sFz4')
        ->and($delegate->rank)->toBeNull()
        ->and($delegate->is_resigned)->toBeFalse()
        ->and($delegate->isClaimed())->toBeFalse()
        ->and(SignedMessage::fromInput($signed)->verify('ark-claim:signable_one', $delegate->public_key))->toBeTrue()
        ->and(Delegate::query()->whereIn('username', array_keys(DelegateSeeder::SIGNABLE_DELEGATES))->count())->toBe(3);
});

it('should seed the active set the deployment configures', function () {
    config()->set('services.ark.active_set_size', 3);

    $this->seed(DelegateSeeder::class);

    expect(Delegate::query()->active()->count())->toBe(3)
        ->and(Delegate::query()->standby()->count())->toBe(60);
});

it('should derive signable delegate addresses on the configured crypto network', function () {
    config()->set('services.ark.crypto_network', 'devnet');

    $this->seed(DelegateSeeder::class);

    expect(Delegate::query()->where('username', 'signable_one')->sole()->address)
        ->toBe('DPUKq4BcbSsh8dvfSuM13LvYJvfZRzfL6p');
});

it('should refuse a crypto network the crypto package does not know', function () {
    config()->set('services.ark.crypto_network', 'mainsail');

    expect(fn () => $this->seed(DelegateSeeder::class))->toThrow(UnexpectedValueException::class);
});

it('should add the signable delegates to existing delegates only once', function () {
    Delegate::factory()->create(['rank' => 1]);

    $this->seed(DelegateSeeder::class);
    $this->seed(DelegateSeeder::class);

    expect(Delegate::query()->count())->toBe(4);
});
