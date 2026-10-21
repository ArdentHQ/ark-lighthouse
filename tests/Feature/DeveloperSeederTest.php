<?php

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\DeveloperSeeder;
use Illuminate\Support\Facades\Hash;

it('seeds the ardent developers as admins', function () {
    $this->seed(DeveloperSeeder::class);

    expect(User::query()->where('role', UserRole::Admin)->pluck('email')->sort()->values()->all())->toBe([
        'alex@ardenthq.com',
        'alfonso@ardenthq.com',
        'goga@ardenthq.com',
        'michel@ardenthq.com',
        'rok@ardenthq.com',
        'sam@ardenthq.com',
        'shahin@ardenthq.com',
    ]);

    expect(User::where('email', 'alex@ardenthq.com')->first()->isAdmin())->toBeTrue()
        ->and(User::where('email', 'user@example.com')->first()->isAdmin())->toBeFalse();
});

it('seeds a regular user that can log in with the default password', function () {
    $this->seed(DeveloperSeeder::class);

    $user = User::query()->firstWhere('email', 'user@example.com');

    expect($user->role)->toBe(UserRole::User)
        ->and(Hash::check('password', $user->password))->toBeTrue();
});

it('does not duplicate or overwrite existing users when run again', function () {
    $user = User::factory()->create(['email' => 'user@example.com', 'name' => 'Existing User']);

    $this->seed(DeveloperSeeder::class);
    $this->seed(DeveloperSeeder::class);

    expect(User::query()->count())->toBe(8)
        ->and($user->fresh()->name)->toBe('Existing User');
});
