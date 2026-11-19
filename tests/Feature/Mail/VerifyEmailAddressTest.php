<?php

declare(strict_types=1);

use App\Mail\VerifyEmailAddress;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;

it('should link to the verification url and say when it expires', function () {
    config(['auth.verification.expire' => 120]);

    new VerifyEmailAddress('https://lighthouse.test/email/verify/1/abc')
        ->assertHasSubject('Verify your email address')
        ->assertSeeInHtml('https://lighthouse.test/email/verify/1/abc')
        ->assertSeeInHtml('This link expires in 2 hours.')
        ->assertSeeInOrderInText([
            'Verify your email address',
            'Verify email address: https://lighthouse.test/email/verify/1/abc',
            'This link expires in 2 hours.',
        ]);
});

it('should send the designed mail when a user verifies their email', function () {
    $user = User::factory()->unverified()->create();

    $mail = new VerifyEmail()->toMail($user);

    expect($mail)->toBeInstanceOf(VerifyEmailAddress::class)
        ->and($mail->hasTo($user->email))->toBeTrue()
        ->and($mail->verificationUrl)->toContain('/email/verify/'.$user->getKey());
});
