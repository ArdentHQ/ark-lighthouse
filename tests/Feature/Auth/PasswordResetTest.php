<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::resetPasswords());
});

it('reset password link screen can be rendered', function () {
    $response = $this->get(route('password.request'));

    $response->assertOk();
});

it('reset password link can be requested', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class);
});

it('shows the sent state after requesting a link', function () {
    Notification::fake();

    $user = User::factory()->create();

    $response = $this->from(route('password.request'))
        ->post(route('password.email'), ['email' => $user->email]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('password.request'));

    $this->get(route('password.request'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/forgot-password')
            ->where('status', 'We have emailed your password reset link.'),
        );
});

it('responds to an unknown email the same way as a known one', function () {
    Notification::fake();

    $response = $this->from(route('password.request'))
        ->post(route('password.email'), ['email' => 'nobody@example.com']);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('password.request'))
        ->assertSessionHas('status', 'We have emailed your password reset link.');

    Notification::assertNothingSent();
});

it('still reports a throttled reset link request', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email]);

    $response = $this->from(route('password.request'))
        ->post(route('password.email'), ['email' => $user->email]);

    $response->assertSessionHasErrors(['email' => 'Please wait before retrying.']);
});

it('reset password screen can be rendered', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
        $response = $this->get(route('password.reset', $notification->token));

        $response->assertOk();

        return true;
    });
});

it('marks a fresh reset link as valid', function () {
    $user = User::factory()->create();
    $token = Password::createToken($user);

    $response = $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]));

    $response->assertInertia(fn (Assert $page) => $page->where('isLinkValid', true));
});

it('marks a reset link with an unknown token as invalid', function () {
    $user = User::factory()->create();

    $response = $this->get(route('password.reset', ['token' => 'unknown-token', 'email' => $user->email]));

    $response->assertInertia(fn (Assert $page) => $page->where('isLinkValid', false));
});

it('marks an expired reset link as invalid', function () {
    $user = User::factory()->create();
    $token = Password::createToken($user);

    $this->travel(61)->minutes();

    $response = $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]));

    $response->assertInertia(fn (Assert $page) => $page->where('isLinkValid', false));
});

it('password can be reset with valid token', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
        $resetPage = route('password.reset', ['token' => $notification->token, 'email' => $user->email]);

        $response = $this->from($resetPage)->post(route('password.update'), [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'new-Password-123!',
            'password_confirmation' => 'new-Password-123!',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect($resetPage);

        $this->get($resetPage)
            ->assertInertia(fn (Assert $page) => $page
                ->component('auth/reset-password')
                ->where('status', 'Your password has been reset.'),
            );

        expect(Hash::check('new-Password-123!', $user->fresh()->password))->toBeTrue();

        return true;
    });
});

it('returns the reset status as json when requested', function () {
    $user = User::factory()->create();
    $token = Password::createToken($user);

    $response = $this->postJson(route('password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'new-Password-123!',
        'password_confirmation' => 'new-Password-123!',
    ]);

    $response->assertOk()->assertExactJson(['message' => 'Your password has been reset.']);
});

it('password cannot be reset with invalid token', function () {
    $user = User::factory()->create();

    $response = $this->post(route('password.update'), [
        'token' => 'invalid-token',
        'email' => $user->email,
        'password' => 'newpassword123',
        'password_confirmation' => 'newpassword123',
    ]);

    $response->assertSessionHasErrors('email');
});
