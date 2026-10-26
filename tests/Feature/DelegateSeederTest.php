<?php

declare(strict_types=1);

use App\Models\Delegate;
use Database\Seeders\DelegateSeeder;

it('should seed ranked and resigned delegates with an active set', function () {
    $this->seed(DelegateSeeder::class);

    expect(Delegate::query()->count())->toBe(65)
        ->and(Delegate::query()->where('is_resigned', true)->count())->toBe(5)
        ->and(Delegate::query()->active()->count())->toBe(51);
});

it('should not seed when delegates already exist', function () {
    Delegate::factory()->create();

    $this->seed(DelegateSeeder::class);

    expect(Delegate::query()->count())->toBe(1);
});
