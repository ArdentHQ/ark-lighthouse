<?php

declare(strict_types=1);

use App\Mail\ActiveSetChanged;
use App\Models\Delegate;
use Illuminate\Database\Eloquent\Collection;

/**
 * @param  list<string>  $joined
 * @param  list<string>  $left
 */
function activeSetChangedMail(array $joined = [], array $left = []): ActiveSetChanged
{
    return new ActiveSetChanged(
        508116,
        new Collection(array_map(fn (string $username) => new Delegate(['username' => $username]), $joined)),
        new Collection(array_map(fn (string $username) => new Delegate(['username' => $username]), $left)),
        'https://lighthouse.test/dashboard',
    );
}

it('should name the delegate when only one joined or left', function (ActiveSetChanged $mail, string $title) {
    $mail->assertHasSubject($title)
        ->assertSeeInHtml($title.' in round 508,116.');
})->with([
    'joined' => [fn () => activeSetChangedMail(joined: ['nova_node']), 'nova_node joined the active set'],
    'left' => [fn () => activeSetChangedMail(left: ['nova_node']), 'nova_node left the active set'],
]);

it('should list every delegate that changed when more than one did', function () {
    activeSetChangedMail(joined: ['nova_node'], left: ['konjice_forge'])
        ->assertHasSubject('Your '.delegateTermPlural().' moved in the active set')
        ->assertSeeInOrderInHtml(['nova_node', 'Joined', 'konjice_forge', 'Left']);
});

it('should send a plain text version alongside the html', function () {
    activeSetChangedMail(joined: ['nova_node'], left: ['konjice_forge'])
        ->assertSeeInOrderInText([
            'Active set: Your '.delegateTermPlural().' moved in the active set',
            'Round: 508,116',
            'nova_node (Joined)',
            'konjice_forge (Left)',
            'View dashboard: https://lighthouse.test/dashboard',
        ]);
});

it('should name delegates with the network term', function () {
    config([
        'networks.overrides.delegate_term_singular' => 'validator',
        'networks.overrides.delegate_term_plural' => 'validators',
    ]);

    activeSetChangedMail(joined: ['nova_node'], left: ['konjice_forge'])
        ->assertHasSubject('Your validators moved in the active set')
        ->assertSeeInHtml('Only validators in the active set forge blocks.')
        ->assertSeeInHtml('Your validators</p>', escape: false)
        ->assertSeeInHtml('manage a claimed validator in')
        ->assertSeeInOrderInText([
            'Only validators in the active set forge blocks.',
            'Your validators:',
            'manage a claimed validator in',
        ]);
});

it('should warn when a delegate left the active set', function (ActiveSetChanged $mail, string $badge, string $icon) {
    $mail->assertSeeInHtml($badge)->assertSeeInHtml($icon);
})->with([
    'joined' => [fn () => activeSetChangedMail(joined: ['nova_node']), 'badge-label-info', 'images/mail/user-login.png'],
    'left' => [fn () => activeSetChangedMail(joined: ['nova_node'], left: ['konjice_forge']), 'badge-label-warning', 'images/mail/user-logout.png'],
]);
