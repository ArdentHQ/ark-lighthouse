<?php

declare(strict_types=1);

use App\Models\Delegate;
use App\Models\User;
use App\Notifications\DelegateUnclaimedAfterResigning;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Fixtures\TestDelegate;

function notifyUnclaimedDelegate(User $user, TestDelegate $delegate, bool $withUsername = true): void
{
    $user->notify(new DelegateUnclaimedAfterResigning(
        Delegate::factory()->resigned()->make($delegate->attributes($withUsername)),
    ));
}

it('shares the delegates that were unclaimed', function () {
    $user = User::factory()->create();
    notifyUnclaimedDelegate($user, TestDelegate::Alpha);
    notifyUnclaimedDelegate($user, TestDelegate::Bravo);

    $this->actingAs($user)
        ->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('unclaimedDelegates', [TestDelegate::Alpha->username(), TestDelegate::Bravo->username()]),
        );
});

it('shares the address of unclaimed delegates without a username', function () {
    $user = User::factory()->create();
    notifyUnclaimedDelegate($user, TestDelegate::Charlie, withUsername: false);

    $this->actingAs($user)
        ->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('unclaimedDelegates', [TestDelegate::Charlie->address()]),
        );
});

it('shares no unclaimed delegates with guests', function () {
    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->where('unclaimedDelegates', []));
});

it('hides the notice once the user dismisses it', function () {
    $user = User::factory()->create();
    notifyUnclaimedDelegate($user, TestDelegate::Alpha);
    notifyUnclaimedDelegate($user, TestDelegate::Bravo);

    $this->actingAs($user)
        ->from(route('home'))
        ->delete(route('unclaimed-delegates-notice.destroy'))
        ->assertRedirect(route('home'));

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->where('unclaimedDelegates', []));
});

it('does not dismiss the notice of another user', function () {
    $owner = User::factory()->create();
    notifyUnclaimedDelegate($owner, TestDelegate::Alpha);

    $this->actingAs(User::factory()->create())
        ->delete(route('unclaimed-delegates-notice.destroy'));

    expect($owner->unreadNotifications()->count())->toBe(1);
});
