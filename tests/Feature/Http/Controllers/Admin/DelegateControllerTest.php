<?php

declare(strict_types=1);

use App\Models\Delegate;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('should redirect guests to the login page', function () {
    $this->get(route('admin.delegates'))
        ->assertRedirect(route('login'));
});

it('should forbid users without admin access', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.delegates'))
        ->assertForbidden();
});

it('should show admins the delegate stats with claimed delegates counted', function () {
    Delegate::factory()->count(2)->create();
    Delegate::factory()->claimed()->create();
    Delegate::factory()->resigned()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.delegates'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/delegates')
            ->where('stats', [
                'total' => 4,
                'claimed' => 1,
                'pendingConfirmation' => 0,
                'unclaimed' => 3,
            ]),
        );
});
