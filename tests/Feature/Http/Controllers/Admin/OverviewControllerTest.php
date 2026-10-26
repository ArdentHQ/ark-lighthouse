<?php

declare(strict_types=1);

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('should redirect guests to the login page', function () {
    $this->get(route('admin.overview'))
        ->assertRedirect(route('login'));
});

it('should forbid users without admin access', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.overview'))
        ->assertForbidden();
});

it('should show admins the adoption overview', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.overview'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/overview'));
});
