<?php

use App\Enums\UserRole;
use App\Models\User;

it('promotes a regular user to admin', function () {
    $user = User::factory()->create(['email' => 'jane@example.com']);

    $this->artisan('user:promote', ['email' => 'jane@example.com'])
        ->expectsOutputToContain('[jane@example.com] has been promoted to admin.')
        ->assertSuccessful();

    expect($user->fresh()->role)->toBe(UserRole::Admin);
});

it('leaves an existing admin unchanged', function () {
    $user = User::factory()->admin()->create(['email' => 'jane@example.com']);

    $this->artisan('user:promote', ['email' => 'jane@example.com'])
        ->expectsOutputToContain('[jane@example.com] is already an admin.')
        ->assertSuccessful();

    expect($user->fresh()->role)->toBe(UserRole::Admin);
});

it('fails when no user has the given email', function () {
    $user = User::factory()->create(['email' => 'jane@example.com']);

    $this->artisan('user:promote', ['email' => 'missing@example.com'])
        ->expectsOutputToContain('No user found with that email.')
        ->assertFailed();

    expect($user->fresh()->role)->toBe(UserRole::User);
});
