<?php

declare(strict_types=1);

use App\Mail\ConfirmNewEmailAddress;
use App\Models\User;
use App\Notifications\VerifyNewEmail;
use Illuminate\Notifications\AnonymousNotifiable;

it('should show the new email address and link to the verification url', function () {
    new ConfirmNewEmailAddress('new@example.com', 'https://lighthouse.test/settings/email/verify/1/abc')
        ->assertHasSubject('Confirm your new email address')
        ->assertSeeInHtml('new@example.com</strong>', escape: false)
        ->assertSeeInHtml('https://lighthouse.test/settings/email/verify/1/abc')
        ->assertSeeInOrderInText([
            'account to new@example.com.',
            'Verify email address: https://lighthouse.test/settings/email/verify/1/abc',
        ]);
});

it('should escape the new email address', function () {
    new ConfirmNewEmailAddress('<b>new</b>@example.com', 'https://lighthouse.test')
        ->assertDontSeeInHtml('<b>new</b>', escape: false);
});

it('should send the designed mail to the pending email address', function () {
    $user = User::factory()->create(['pending_email' => 'new@example.com']);

    $mail = new VerifyNewEmail($user)->toMail(new AnonymousNotifiable()->route('mail', 'new@example.com'));

    expect($mail)->toBeInstanceOf(ConfirmNewEmailAddress::class)
        ->and($mail->hasTo('new@example.com'))->toBeTrue()
        ->and($mail->newEmail)->toBe('new@example.com');
});
