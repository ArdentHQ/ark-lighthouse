<?php

declare(strict_types=1);

use App\Mail\EmailAddressChanged;
use Illuminate\Support\Carbon;

it('should only hint at the new email address', function () {
    new EmailAddressChanged('nova@example.com', Carbon::parse('2026-11-17 15:20:00', 'UTC'))
        ->assertHasSubject('Your email address has been changed')
        ->assertSeeInHtml('n•••@example.com')
        ->assertDontSeeInHtml('nova@example.com')
        ->assertSeeInHtml('17 Nov 2026, 15:20 UTC')
        ->assertSeeInOrderInText([
            'New email: n•••@example.com',
            'Changed at: 17 Nov 2026, 15:20 UTC',
        ]);
});

it('should link to the configured support url', function () {
    config(['app.support_url' => 'https://support.example.com']);

    new EmailAddressChanged('nova@example.com', now())
        ->assertSeeInHtml('href="https://support.example.com"', escape: false)
        ->assertSeeInText('Contact support: https://support.example.com');
});
