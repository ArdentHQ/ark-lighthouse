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

it('should show admins the delegate stats with every delegate unclaimed', function () {
    Delegate::factory()->count(3)->create();
    Delegate::factory()->resigned()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.delegates'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/delegates')
            ->where('stats', [
                'total' => 4,
                'claimed' => 0,
                'pendingConfirmation' => 0,
                'unclaimed' => 4,
            ]),
        );
});
