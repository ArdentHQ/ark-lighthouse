<?php

declare(strict_types=1);

use App\Models\User;

it('starts every test from the seeded database', function (): void {
    expect(User::query()->where('email', 'user@example.com')->exists())->toBeTrue()
        ->and(User::query()->count())->toBe(8);

    User::factory()->create();
})->repeat(2);
