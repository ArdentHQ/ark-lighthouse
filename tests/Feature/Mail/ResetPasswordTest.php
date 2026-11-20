<?php

declare(strict_types=1);

use App\Mail\ResetPassword;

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
