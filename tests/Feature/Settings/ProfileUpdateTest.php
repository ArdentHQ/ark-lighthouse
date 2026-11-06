<?php

use App\Models\Delegate;
use App\Models\User;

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
