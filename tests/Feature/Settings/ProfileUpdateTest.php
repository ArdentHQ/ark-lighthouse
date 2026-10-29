<?php

use App\Models\Delegate;
use App\Models\User;

it('profile page is displayed', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('profile.edit'));

    $response->assertOk();
});

it('profile information can be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $user->refresh();

    expect($user->name)->toBe('Test User');
    expect($user->email)->toBe('test@example.com');
    expect($user->email_verified_at)->toBeNull();
});

it('email verification status is unchanged when the email address is unchanged', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'email' => $user->email,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    expect($user->refresh()->email_verified_at)->not->toBeNull();
});

it('user can delete their account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->delete(route('profile.destroy'), [
            'confirmation' => 'DELETE',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('login'))
        ->assertInertiaFlash('toast.title', 'Account deleted');

    $this->assertGuest();
    expect($user->fresh())->toBeNull();
});

it('unclaims the delegates of a deleted account unless another account claimed them', function () {
    $user = User::factory()->create();
    $owned = Delegate::factory()->claimed($user)->create();
    $shared = Delegate::factory()->claimed($user)->create();
    $shared->users()->attach(User::factory()->create());

    $this->actingAs($user)
        ->delete(route('profile.destroy'), ['confirmation' => 'DELETE'])
        ->assertSessionHasNoErrors();

    expect($owned->isClaimed())->toBeFalse()
        ->and($shared->isClaimed())->toBeTrue();
});

it('keeps the account unless DELETE is typed to confirm', function (?string $confirmation) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('settings.edit'))
        ->delete(route('profile.destroy'), ['confirmation' => $confirmation])
        ->assertSessionHasErrors('confirmation')
        ->assertRedirect(route('settings.edit'));

    expect($user->fresh())->not->toBeNull();
})->with(['delete', 'DELETE ME', null]);
