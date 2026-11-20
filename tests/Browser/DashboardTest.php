<?php

declare(strict_types=1);

use App\Models\Delegate;
use App\Models\Milestone;
use App\Models\Release;
use App\Models\User;

const SEEDED_USER_EMAIL = 'user@example.com';

const MY_DELEGATES = 'section[aria-labelledby="my-delegates-heading"]';

/**
 * The first delegate the user sees: a table row on wide screens, a card on
 * narrow ones.
 */
const MY_DELEGATES_FIRST_ENTRY = MY_DELEGATES.' :is(tbody tr, ul > li):visible >> nth=0';

const MILESTONES = 'section[aria-labelledby="milestones-heading"]';

const MILESTONE_LIST = MILESTONES.' ol:visible';

/**
 * The regular user DeveloperSeeder creates and DelegateSeeder claims the
 * active set for.
 */
function seededUser(): User
{
    return User::query()->where('email', SEEDED_USER_EMAIL)->sole();
}

/**
 * The published release ReleaseSeeder creates.
 */
function seededRelease(): Release
{
    return Release::latestPublished() ?? throw new LogicException('ReleaseSeeder publishes a release.');
}

beforeEach(function (): void {
    fakeBlockRate(height: 30_000_000);
});

/**
 * State: ReleaseSeeder's release, which DelegateUpgradeSeeder confirms for the
 * user's top claimed delegates and leaves the rest of DelegateSeeder's claims
 * pending.
 */
it('shows the seeded user the delegates still to confirm the latest release', function (int $width): void {
    $user = seededUser();
    $claimedCount = $user->delegates()->count();
    $notUpdatedCount = $user->delegates()->whereDoesntHave('upgrades')->count();

    signInAs($width, SEEDED_USER_EMAIL)
        ->assertPathIs('/dashboard')
        ->assertSee(seededRelease()->title)
        ->assertSee("{$notUpdatedCount} of your ".delegateTermPlural()." haven't been marked as updated")
        ->assertSee(($claimedCount - $notUpdatedCount)." of {$claimedCount} updated")
        ->assertButtonDisabled('Mark as updated')
        ->assertNoJavaScriptErrors();
})->with('widths');

/**
 * State: the pending confirmations DelegateUpgradeSeeder leaves for
 * ReleaseSeeder's release on the delegates DelegateSeeder claims. Once every
 * one is confirmed the release is no longer pending, so the block goes away.
 */
it('lets the seeded user confirm every pending upgrade', function (int $width): void {
    $user = seededUser();
    $claimedCount = $user->delegates()->count();
    $notUpdatedCount = $user->delegates()->whereDoesntHave('upgrades')->count();

    $page = signInAs($width, SEEDED_USER_EMAIL);

    foreach (range(1, $notUpdatedCount) as $ignored) {
        $page->click('button[role="checkbox"][data-state="unchecked"]:not([disabled]) >> nth=0');
    }

    $page->click('Save changes')
        ->assertSee('All '.delegateTermPlural().' updated')
        ->assertSee("All {$claimedCount} ".delegateTermPlural().' have been marked as updated.')
        ->assertDontSee("haven't been marked as updated")
        ->assertNoJavaScriptErrors();

    expect($user->delegates()->whereDoesntHave('upgrades')->exists())->toBeFalse();
})->with('widths');

/**
 * State: DelegateSeeder's ranked delegates and claims, and DelegateUpgradeSeeder's
 * confirmations of ReleaseSeeder's release on the top ranks.
 */
it('lists the seeded user\'s claimed delegates with their confirmed version', function (int $width): void {
    $topDelegate = Delegate::query()->where('rank', 1)->sole();
    $unclaimedDelegate = Delegate::query()->whereNotNull('rank')->whereDoesntHave('users')->orderBy('rank')->firstOrFail();

    $page = signInAs($width, SEEDED_USER_EMAIL)
        ->assertSeeIn(MY_DELEGATES, 'My '.delegateTermPlural())
        ->assertDontSeeIn(MY_DELEGATES, $unclaimedDelegate->username)
        ->assertNoJavaScriptErrors();

    expect($page->text(MY_DELEGATES_FIRST_ENTRY))
        ->toContain($topDelegate->username)
        ->toContain('v'.seededRelease()->version);
})->with('widths');

/**
 * State: ReleaseSeeder publishes its release without a milestone, and the
 * milestones MilestoneSeeder adds belong to no release.
 */
it('shows no upcoming milestones while no published release has one', function (int $width): void {
    signInAs($width, SEEDED_USER_EMAIL)
        ->assertSeeIn(MILESTONES, 'No upcoming milestones')
        ->assertNoJavaScriptErrors();
})->with('widths');

/**
 * State: MilestoneFactory adds a milestone above the faked chain height to
 * ReleaseSeeder's release.
 */
it('shows the upcoming milestone of the seeded release', function (int $width): void {
    Milestone::factory()->create(['height' => 30_002_000]);
    seededRelease()->milestones()->attach(30_002_000);

    signInAs($width, SEEDED_USER_EMAIL)
        ->assertSeeIn(MILESTONE_LIST, seededRelease()->title)
        ->assertSeeIn(MILESTONE_LIST, '30,002,000')
        ->assertDontSeeIn(MILESTONES, 'No upcoming milestones')
        ->assertNoJavaScriptErrors();
})->with('widths');
