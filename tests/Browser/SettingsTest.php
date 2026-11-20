<?php

declare(strict_types=1);

use App\Models\User;

/**
 * The verified plain user DeveloperSeeder creates.
 */
const SETTINGS_USER_EMAIL = 'user@example.com';

const SETTINGS_UNVERIFIED_USER_EMAIL = 'unverified@example.com';

function settingsUser(): User
{
    return User::query()->where('email', SETTINGS_USER_EMAIL)->sole();
}

/**
 * Open the notification preferences panel the settings page keeps behind its
 * Manage button.
 */
function openNotificationPreferences(): string
{
    return 'button:has-text("Manage")';
}

/**
 * State: the seeded user keeps the default notification choices, with regular
 * releases on and missed blocks off.
 */
it('keeps a notification choice after the page reloads', function (int $width): void {
    signInAs($width, SETTINGS_USER_EMAIL)
        ->navigate(route('settings.edit'))
        ->click(openNotificationPreferences())
        ->assertAriaAttribute('#notify_releases', 'checked', 'true')
        ->assertAriaAttribute('#notify_missed_blocks', 'checked', 'false')
        ->click('#notify_releases')
        ->click('#notify_missed_blocks')
        ->click('Save Change')
        ->waitForText('Notification settings updated')
        ->refresh()
        ->click(openNotificationPreferences())
        ->assertAriaAttribute('#notify_releases', 'checked', 'false')
        ->assertAriaAttribute('#notify_missed_blocks', 'checked', 'true')
        ->assertNoJavaScriptErrors();

    expect(settingsUser())
        ->notify_releases->toBeFalse()
        ->notify_missed_blocks->toBeTrue();
})->with('widths');

it('keeps network upgrade notices always on', function (int $width): void {
    signInAs($width, SETTINGS_USER_EMAIL)
        ->navigate(route('settings.edit'))
        ->click(openNotificationPreferences())
        ->assertSee('Always on')
        ->assertAriaAttribute('#notify_mandatory_releases', 'checked', 'true')
        ->assertDisabled('#notify_mandatory_releases')
        ->assertNoJavaScriptErrors();
})->with('widths');

/**
 * State: the seeded user's email is verified and has no pending change.
 */
it('shows the account email and asks to verify a new one', function (int $width): void {
    signInAs($width, SETTINGS_USER_EMAIL)
        ->navigate(route('settings.edit'))
        ->assertSee(SETTINGS_USER_EMAIL)
        ->assertSee('Verified')
        ->assertDontSee('Unverified')
        ->click('Change email')
        ->assertValue('[role=dialog] input[type=email][disabled]', SETTINGS_USER_EMAIL)
        ->fill('[role=dialog] input[type=email]:not([disabled])', 'node-operator@example.com')
        ->click('[role=dialog] button[type=submit]')
        ->waitForText('Check your inbox')
        ->assertSee(SETTINGS_USER_EMAIL)
        ->assertNoJavaScriptErrors();

    expect(settingsUser())
        ->email->toBe(SETTINGS_USER_EMAIL)
        ->pending_email->toBe('node-operator@example.com');
})->with('widths');

/**
 * State: UserFactory adds a user who never verified their email.
 */
it('lets an unverified user open the settings', function (int $width): void {
    User::factory()->unverified()->create(['email' => SETTINGS_UNVERIFIED_USER_EMAIL]);

    signInAs($width, SETTINGS_UNVERIFIED_USER_EMAIL)
        ->navigate(route('settings.edit'))
        ->assertPathIs('/settings')
        ->assertSee(SETTINGS_UNVERIFIED_USER_EMAIL)
        ->assertSee('Unverified')
        ->click(openNotificationPreferences())
        ->assertSee('Network Upgrade')
        ->assertNoJavaScriptErrors();
})->with('widths');
