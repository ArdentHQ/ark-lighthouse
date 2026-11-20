<?php

declare(strict_types=1);

use App\Mail\ActiveSetChanged;
use App\Models\Delegate;

function activeSetChangedMail(bool $hasJoined = true, int $rank = 3): ActiveSetChanged
{
    return new ActiveSetChanged(
        new Delegate(['username' => 'nova_node']),
        $hasJoined,
        $rank,
        'https://lighthouse.test/dashboard',
    );
}

it('should use the delegate name in the subject when joining', function () {
    activeSetChangedMail(hasJoined: true)
        ->assertHasSubject('nova_node joined the active set');
});

it('should use the delegate name in the subject when leaving', function () {
    activeSetChangedMail(hasJoined: false)
        ->assertHasSubject('nova_node left the active set');
});

it('shows rank and active status when delegate joined', function () {
    activeSetChangedMail(hasJoined: true, rank: 5)
        ->assertSeeInHtml('status-active')
        ->assertSeeInHtml('#5')
        ->assertSeeInHtml('Active');
});

it('shows rank and standby status when delegate left', function () {
    activeSetChangedMail(hasJoined: false, rank: 54)
        ->assertSeeInHtml('status-standby')
        ->assertSeeInHtml('#54')
        ->assertSeeInHtml('Standby');
});

it('should send a plain text version alongside the html when joining', function () {
    activeSetChangedMail(hasJoined: true, rank: 3)
        ->assertSeeInOrderInText([
            'nova_node entered the active set',
            'Validator: nova_node',
            'Current rank: #3',
            'Status: Active',
            'View validator: https://lighthouse.test/dashboard',
        ]);
});

it('should send a plain text version alongside the html when leaving', function () {
    activeSetChangedMail(hasJoined: false, rank: 54)
        ->assertSeeInOrderInText([
            'nova_node left the active set',
            'Validator: nova_node',
            'Current rank: #54',
            'Status: Standby',
            'View validator: https://lighthouse.test/dashboard',
        ]);
});

it('should name delegates with the network term', function () {
    config([
        'networks.overrides.delegate_term_singular' => 'validator',
        'networks.overrides.delegate_term_plural' => 'validators',
    ]);

    activeSetChangedMail()
        ->assertSeeInHtml('forging position alerts are turned on');
});
