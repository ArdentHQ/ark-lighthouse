<?php

declare(strict_types=1);

use App\Mail\EmailAddressChanged;

it('uses the correct subject', function (): void {
    (new EmailAddressChanged('old@example.com', 'new@example.com'))
        ->assertHasSubject('Your email address has been changed');
});

it('shows the new email address in the html body', function (): void {
    (new EmailAddressChanged('old@example.com', 'new@example.com'))
        ->assertSeeInHtml('new@example.com');
});

it('sends a plain text version alongside the html', function (): void {
    (new EmailAddressChanged('old@example.com', 'new@example.com'))
        ->assertSeeInOrderInText([
            'Your email address has been changed',
            'new@example.com',
            'If you didn\'t make this change, contact support immediately.',
            'Manage account',
        ]);
});
