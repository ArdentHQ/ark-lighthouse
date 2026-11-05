<?php

declare(strict_types=1);

use App\Models\Delegate;
use App\Models\User;
use App\Notifications\DelegateUnclaimedAfterResigning;
use Inertia\Testing\AssertableInertia as Assert;

function notifyUnclaimedDelegate(User $user, ?string $username = 'alpha', string $address = 'AAlpha'): void
{
    $user->notify(new DelegateUnclaimedAfterResigning(Delegate::factory()->resigned()->make(['username' => $username, 'address' => $address])));
}

it('shares the delegates that were unclaimed', function () {
    $user = User::factory()->create();
    notifyUnclaimedDelegate($user, 'alpha');
    notifyUnclaimedDelegate($user, 'bravo');

    $this->actingAs($user)
        ->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('unclaimedDelegates', ['alpha', 'bravo']),
        );
});

it('shares the address of unclaimed delegates without a username', function () {
    $user = User::factory()->create();
    notifyUnclaimedDelegate($user, null, 'AUnnamed');

    $this->actingAs($user)
        ->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('unclaimedDelegates', ['AUnnamed']),
        );
});

it('shares no unclaimed delegates with guests', function () {
    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->where('unclaimedDelegates', []));
});

it('hides the notice once the user dismisses it', function () {
    $user = User::factory()->create();
    notifyUnclaimedDelegate($user, 'alpha');
    notifyUnclaimedDelegate($user, 'bravo');

    $this->actingAs($user)
        ->from(route('home'))
        ->delete(route('unclaimed-delegates-notice.destroy'))
        ->assertRedirect(route('home'));

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->where('unclaimedDelegates', []));
});

it('does not dismiss the notice of another user', function () {
    $owner = User::factory()->create();
    notifyUnclaimedDelegate($owner);

    $this->actingAs(User::factory()->create())
        ->delete(route('unclaimed-delegates-notice.destroy'));

    expect($owner->unreadNotifications()->count())->toBe(1);
});
