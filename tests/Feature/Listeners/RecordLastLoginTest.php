<?php

declare(strict_types=1);

use App\Models\User;

it('should record when the user logs in', function () {
    $this->freezeSecond();
    $user = User::factory()->create(['last_login_at' => now()->subWeek()]);
    $otherUser = User::factory()->create(['last_login_at' => null]);

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    expect($user->fresh()->last_login_at)->toEqual(now())
        ->and($otherUser->fresh()->last_login_at)->toBeNull();
});

it('should not record a failed login attempt', function () {
    $user = User::factory()->create(['last_login_at' => null]);

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    expect($user->fresh()->last_login_at)->toBeNull();
});
