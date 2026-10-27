<?php

declare(strict_types=1);

use App\Models\Delegate;
use App\Models\User;
use App\Notifications\DelegateUnclaimedAfterResigning;
use Inertia\Testing\AssertableInertia as Assert;

function unclaimedDelegateNotice(User $user, string $username = 'alpha'): string
{
    $user->notify(new DelegateUnclaimedAfterResigning(Delegate::factory()->resigned()->make(['username' => $username])));

    return $user->unreadNotifications()->latest()->value('id');
}

it('shares the notices for the delegates that were unclaimed', function () {
    $user = User::factory()->create();
    $noticeId = unclaimedDelegateNotice($user);

    $this->actingAs($user)
        ->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('unclaimedDelegateNotices', [['id' => $noticeId, 'username' => 'alpha']]),
        );
});

it('shares no notices with guests', function () {
    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->where('unclaimedDelegateNotices', []));
});

it('hides a notice once the user dismisses it', function () {
    $user = User::factory()->create();
    $noticeId = unclaimedDelegateNotice($user);

    $this->actingAs($user)
        ->from(route('home'))
        ->delete(route('unclaimed-delegate-notices.destroy', $noticeId))
        ->assertRedirect(route('home'));

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->where('unclaimedDelegateNotices', []));
});

it('does not dismiss notices of another user', function () {
    $noticeId = unclaimedDelegateNotice(User::factory()->create());

    $this->actingAs(User::factory()->create())
        ->delete(route('unclaimed-delegate-notices.destroy', $noticeId))
        ->assertNotFound();
});
