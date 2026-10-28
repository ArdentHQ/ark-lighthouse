<?php

declare(strict_types=1);

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('redirects guests to the login page', function () {
    $this->get(route('notifications.edit'))
        ->assertRedirect(route('login'));
});

it('enables milestone reminders and releases for new accounts', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('notifications.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/notifications')
            ->where('preferences', [
                'notify_milestone_reminders' => true,
                'notify_releases' => true,
            ]),
        );
});

it('updates the optional notifications', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('notifications.update'), [
            'notify_milestone_reminders' => false,
            'notify_releases' => true,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('notifications.edit'));

    expect($user->refresh())
        ->notify_milestone_reminders->toBeFalse()
        ->notify_releases->toBeTrue();
});

it('requires a choice for every optional notification', function () {
    $this->actingAs(User::factory()->create())
        ->put(route('notifications.update'), ['notify_releases' => 'maybe'])
        ->assertSessionHasErrors(['notify_milestone_reminders', 'notify_releases']);
});
