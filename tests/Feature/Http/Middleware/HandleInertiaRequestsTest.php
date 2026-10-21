<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('shares granted permission flags with admins', function () {
    $user = User::factory()->admin()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.permissions', ['canAccessAdmin' => true]),
        );
});

it('shares denied permission flags with regular users', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.permissions', ['canAccessAdmin' => false]),
        );
});

it('shares denied permission flags with guests', function () {
    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.permissions', ['canAccessAdmin' => false]),
        );
});
