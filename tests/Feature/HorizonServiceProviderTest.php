<?php

declare(strict_types=1);

use App\Models\User;

it('should forbid guests from the horizon dashboard', function () {
    $this->get(route('horizon.index'))
        ->assertForbidden();
});

it('should forbid users without admin access from the horizon dashboard', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('horizon.index'))
        ->assertForbidden();
});

it('should show admins the horizon dashboard', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('horizon.index'))
        ->assertOk();
});
