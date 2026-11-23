<?php

declare(strict_types=1);

use App\Models\Delegate;
use App\Models\Release;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * An admin DeveloperSeeder creates.
 */
const DELEGATES_ADMIN_EMAIL = 'rok@ardenthq.com';

/**
 * The plain user DelegateSeeder claims the active set for.
 */
const DELEGATES_USER_EMAIL = 'user@example.com';

/**
 * DelegateSeeder keeps the active set size in the cache, which the array store
 * forgets between tests, so each test restores it to keep the top ranks active.
 */
beforeEach(function (): void {
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, config()->integer('services.ark.active_set_size'));
});

/**
 * The badge with exactly the given label in the delegate's visible table row,
 * or its card on narrow screens. Each row and card also holds the badges for
 * the other widths, hidden, so only the visible one counts.
 */
function delegateBadge(string $delegate, string $label): string
{
    return ":is(tr, li):visible:has-text(\"{$delegate}\") >> text=\"{$label}\" >> visible=true";
}

it('lists the ranked delegates with their status, claim, confirmation and notification', function (int $width): void {
    [$first, , $third] = Delegate::query()->whereNotNull('rank')->orderBy('rank')->limit(3)->pluck('username')->all();

    signInAs($width, DELEGATES_ADMIN_EMAIL)
        ->navigate(route('admin.delegates'))
        ->assertSee(Str::ucfirst(delegateTermPlural()))
        ->assertVisible(delegateBadge($first, 'Active'))
        ->assertVisible(delegateBadge($first, 'Claimed'))
        ->assertVisible(delegateBadge($first, 'Confirmed'))
        ->assertVisible(delegateBadge($first, 'Email Sent'))
        ->assertVisible(delegateBadge($third, 'Active'))
        ->assertVisible(delegateBadge($third, 'Not Claimed'))
        ->assertVisible(delegateBadge($third, 'Pending'))
        ->assertVisible(delegateBadge($third, 'Not Available'))
        ->assertNoJavaScriptErrors();
})->with('widths');

it('shows a claimed delegate that has not upgraded as needing attention with an email to resend', function (int $width): void {
    $delegate = Delegate::query()->notConfirmed()->whereNotNull('username')->orderBy('rank')->firstOrFail();

    signInAs($width, DELEGATES_ADMIN_EMAIL)
        ->navigate(route('admin.delegates', ['search' => $delegate->username]))
        ->assertVisible(delegateBadge($delegate->username, 'Claimed'))
        ->assertVisible(delegateBadge($delegate->username, 'Pending'))
        ->click("button[aria-label=\"View {$delegate->username}\"] >> visible=true")
        ->assertSee('Needs attention')
        ->assertSee("hasn't confirmed")
        ->assertSee(Release::latestPublishedVersion())
        ->assertButtonEnabled('Resend email')
        ->assertNoJavaScriptErrors();
})->with('widths');

it('keeps a plain user out of the admin delegates screen', function (int $width): void {
    signInAs($width, DELEGATES_USER_EMAIL)
        ->navigate(route('admin.delegates'))
        ->assertSee('403')
        ->assertSee('This action is unauthorized.')
        ->assertNotPresent('table');
})->with('widths');
