<?php

declare(strict_types=1);

use App\Models\ChatWebhook;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('redirects guests to the login page', function () {
    $this->get(route('settings.edit'))
        ->assertRedirect(route('login'));
});

it('enables milestone reminders, releases and active set changes for new accounts', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('settings.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/index')
            ->where('notificationPreferences', [
                'notify_releases' => true,
                'notify_milestone_reminders' => true,
                'notify_missed_blocks' => false,
                'notify_active_set_changes' => true,
            ])
            ->where('notifyByEmail', true)
            ->where('twoFactorEnabled', false),
        );
});

it('shows whether two-factor authentication is enabled', function () {
    $this->actingAs(User::factory()->withTwoFactor()->create())
        ->get(route('settings.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('twoFactorEnabled', true));
});

it('shares the chat webhooks', function () {
    config(['services.telegram.bot_token' => '123456789:test-token', 'services.telegram.bot_username' => 'LighthouseBot']);
    $webhook = ChatWebhook::factory()->create(['destination' => ['url' => 'https://hooks.slack.com/services/T000/B000/XXXX']]);

    $this->actingAs($webhook->user)
        ->get(route('settings.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('chatWebhooks', [
            'slack' => ['enabled' => true, 'destination' => ['url' => 'https://hooks.slack.com/services/T000/B000/XXXX']],
            'discord' => ['enabled' => false, 'destination' => null],
            'telegram' => ['enabled' => false, 'destination' => null],
        ]));
});

it('leaves telegram out without a bot', function () {
    config(['services.telegram.bot_token' => null]);

    $this->actingAs(User::factory()->create())
        ->get(route('settings.edit'))
        ->assertInertia(fn (Assert $page) => $page->missing('chatWebhooks.telegram'));
});

it('updates the optional notifications', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('settings.edit'))
        ->put(route('notifications.update'), notificationSettings([
            'notify_releases' => false,
            'notify_milestone_reminders' => true,
            'notify_missed_blocks' => true,
            'notify_active_set_changes' => false,
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('settings.edit'))
        ->assertInertiaFlash('toast', [
            'type' => 'success',
            'title' => 'Notification settings updated',
            'message' => 'Your notification preferences have been saved.',
        ]);

    expect($user->refresh())
        ->notify_releases->toBeFalse()
        ->notify_milestone_reminders->toBeTrue()
        ->notify_missed_blocks->toBeTrue()
        ->notify_active_set_changes->toBeFalse();
});

it('requires a choice for every optional notification', function () {
    $this->actingAs(User::factory()->create())
        ->put(route('notifications.update'), ['notify_releases' => 'maybe'])
        ->assertSessionHasErrors(['notify_releases', 'notify_milestone_reminders', 'notify_missed_blocks', 'notify_active_set_changes', 'notify_by_email']);
});

it('shows the settings page to admins', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('settings.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('settings/index'));
});

it('updates the optional notifications for admins', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->from(route('settings.edit'))
        ->put(route('notifications.update'), notificationSettings([
            'notify_releases' => false,
            'notify_milestone_reminders' => false,
            'notify_missed_blocks' => true,
            'notify_active_set_changes' => false,
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('settings.edit'));

    expect($admin->refresh())
        ->notify_releases->toBeFalse()
        ->notify_missed_blocks->toBeTrue();
});

it('turns email notifications off', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('notifications.update'), notificationSettings(['notify_by_email' => false]))
        ->assertSessionHasNoErrors();

    expect($user->refresh()->notify_by_email)->toBeFalse();

    $this->get(route('settings.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('notifyByEmail', false));
});
