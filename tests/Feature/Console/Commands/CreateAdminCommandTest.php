<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

it('should create a verified admin and email them a password link', function () {
    Notification::fake();

    $this->artisan('user:create-admin', ['email' => 'admin@example.com', 'name' => 'Admin'])
        ->expectsOutputToContain('Created admin@example.com')
        ->assertSuccessful();

    $user = User::query()->firstWhere('email', 'admin@example.com');

    expect($user)
        ->name->toBe('Admin')
        ->role->toBe(UserRole::Admin)
        ->email_verified_at->not->toBeNull();

    Notification::assertSentTo($user, ResetPassword::class);
});

it('should reject an email that is already taken', function () {
    Notification::fake();
    User::factory()->create(['email' => 'admin@example.com', 'role' => UserRole::User]);

    $this->artisan('user:create-admin', ['email' => 'admin@example.com', 'name' => 'Admin'])
        ->expectsOutputToContain('already been taken')
        ->assertFailed();

    expect(User::query()->firstWhere('email', 'admin@example.com')->role)->toBe(UserRole::User);
    Notification::assertNothingSent();
});

it('should reject an invalid email', function () {
    $this->artisan('user:create-admin', ['email' => 'not-an-email', 'name' => 'Admin'])
        ->assertFailed();

    expect(User::query()->count())->toBe(0);
});
