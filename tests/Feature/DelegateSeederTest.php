<?php

declare(strict_types=1);

use App\Models\Delegate;
use App\Models\User;
use Database\Seeders\DelegateSeeder;
use Illuminate\Support\Facades\Cache;

it('should seed ranked and resigned delegates with an active set', function () {
    $this->seed(DelegateSeeder::class);

    expect(Delegate::query()->count())->toBe(65)
        ->and(Delegate::query()->where('is_resigned', true)->count())->toBe(5)
        ->and(Delegate::query()->active()->count())->toBe(51);
});

it('should claim all but 1 in 9 active delegates for the regular user and notify half of them', function () {
    $this->seed(DelegateSeeder::class);

    $user = User::query()->firstWhere('email', 'user@example.com');

    expect(Delegate::query()->whereBelongsTo($user)->count())->toBe(45)
        ->and(Delegate::query()->whereNotNull('user_id')->count())->toBe(45)
        ->and(Delegate::query()->whereNotNull('notified_at')->count())->toBe(23)
        ->and(Delegate::query()->whereNull('user_id')->whereNotNull('notified_at')->exists())->toBeFalse()
        ->and(Delegate::query()->where('rank', 1)->value('user_id'))->toBe($user->id)
        ->and(Delegate::query()->where('rank', 3)->value('user_id'))->toBeNull();
});

it('should only mock claims on existing delegates', function () {
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 2);
    Delegate::factory()->create(['rank' => 1]);
    Delegate::factory()->create(['rank' => 2]);
    Delegate::factory()->create(['rank' => 3]);

    $this->seed(DelegateSeeder::class);

    expect(Delegate::query()->count())->toBe(3)
        ->and(Delegate::query()->whereNotNull('user_id')->pluck('rank')->sort()->values()->all())->toBe([1, 2]);
});

it('should not mock claims once a delegate is claimed', function () {
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 2);
    Delegate::factory()->claimed()->create(['rank' => 1]);
    Delegate::factory()->create(['rank' => 2]);

    $this->seed(DelegateSeeder::class);

    expect(Delegate::query()->whereNotNull('user_id')->count())->toBe(1)
        ->and(Delegate::query()->whereNotNull('notified_at')->exists())->toBeFalse();
});
