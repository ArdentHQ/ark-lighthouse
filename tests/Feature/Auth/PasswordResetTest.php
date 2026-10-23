<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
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

it('shows the sent state with the submitted email after requesting a link', function () {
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
            ->where('status', 'We have emailed your password reset link.')
            ->where('email', $user->email),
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
