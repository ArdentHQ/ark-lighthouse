<?php

declare(strict_types=1);

use App\Mail\ResetPassword;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordNotification;

it('uses the correct subject', function (): void {
    (new ResetPassword('https://lighthouse.test/reset'))
        ->assertHasSubject('Reset your password');
});

it('includes the reset link in the html body', function (): void {
    (new ResetPassword('https://lighthouse.test/reset'))
        ->assertSeeInHtml('https://lighthouse.test/reset');
});

it('sends a plain text version alongside the html', function (): void {
    (new ResetPassword('https://lighthouse.test/reset'))
        ->assertSeeInOrderInText([
            'Reset your password',
            'Reset password: https://lighthouse.test/reset',
        ]);
});

it('sends the designed mail when a user requests a password reset', function (): void {
    $user = User::factory()->create();

    $mail = new ResetPasswordNotification('reset-token')->toMail($user);

    expect($mail)->toBeInstanceOf(ResetPassword::class)
        ->and($mail->hasTo($user->email))->toBeTrue()
        ->and($mail->resetUrl)->toBe(route('password.reset', ['token' => 'reset-token', 'email' => $user->email]));
});
