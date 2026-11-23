<?php

declare(strict_types=1);

use App\Models\User;
use App\Notifications\CenterNotification;
use Pest\Browser\Api\AwaitableWebpage;
use Pest\Browser\Api\Webpage;

/**
 * The user DelegateSeeder claims the active set for.
 */
const NOTIFIED_USER_EMAIL = 'user@example.com';

const NOTIFICATIONS_PANEL = '[role="dialog"]:has-text("Mark all as read")';

/**
 * Give the seeded user a release notice and a missed block notice, both
 * unread, and return the user.
 */
function notifiedUser(): User
{
    $user = User::query()->where('email', NOTIFIED_USER_EMAIL)->sole();
    $delegate = $user->delegates()->orderBy('rank')->firstOrFail();

    $user->notify(CenterNotification::regularRelease('3.7.0'));
    $user->notify(CenterNotification::missedBlock($delegate, 30_000_000));

    return $user;
}

/**
 * Sign in as the notified user and open every notification from the header
 * bell.
 */
function openNotificationsPanel(int $width): AwaitableWebpage|Webpage
{
    return signInAs($width, NOTIFIED_USER_EMAIL)
        ->click('button[aria-label="Notifications, 2 unread"]')
        ->click('View more')
        ->assertSeeIn(NOTIFICATIONS_PANEL, 'Core 3.7.0 is available!')
        ->assertSeeIn(NOTIFICATIONS_PANEL, 'missed a block at height 30,000,000');
}

/**
 * Wait until the header bell names the given label, which carries the unread
 * count, and fail if it never does.
 */
function assertBellReads(AwaitableWebpage|Webpage $page, string $label): AwaitableWebpage|Webpage
{
    expect($page->attribute("button[aria-haspopup=\"menu\"][aria-label=\"{$label}\"]", 'aria-label'))->toBe($label);

    return $page;
}

it('marks a notification as read when the user rests the pointer on it', function (int $width): void {
    $user = notifiedUser();

    $page = openNotificationsPanel($width)
        ->hover(NOTIFICATIONS_PANEL.' li:has-text("Missed block")');

    assertBellReads($page, 'Notifications, 1 unread')
        ->assertNoJavaScriptErrors();

    expect($user->centerNotifications()->whereNull('read_at')->sole()->type)->toBe('regular_release');
})->with('widths');

it('marks every notification as read', function (int $width): void {
    $user = notifiedUser();

    $page = openNotificationsPanel($width)
        ->click('Mark all as read');

    assertBellReads($page, 'Notifications')
        ->assertButtonDisabled('Mark all as read')
        ->assertNoJavaScriptErrors();

    expect($user->centerNotifications()->whereNull('read_at')->exists())->toBeFalse();
})->with('widths');

it('deletes every notification once the user confirms', function (int $width): void {
    $user = notifiedUser();

    $page = openNotificationsPanel($width)
        ->click('Delete all')
        ->assertSee("You're about to delete 2 notifications.")
        ->click('Delete All');

    assertBellReads($page, 'Notifications')
        ->assertSeeIn(NOTIFICATIONS_PANEL, 'No notifications yet')
        ->assertNoJavaScriptErrors();

    expect($user->centerNotifications()->exists())->toBeFalse();
})->with('widths');
