<?php

use App\Models\Delegate;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('shares granted permission flags with admins', function () {
    $user = User::factory()->admin()->create();

    $this->actingAs($user)
        ->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.permissions', ['canAccessAdmin' => true]),
        );
});

it('shares denied permission flags with regular users', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('home'))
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

it('shares how many delegates the user has claimed', function () {
    $user = User::factory()->create();
    Delegate::factory()->count(2)->claimed($user)->create();
    Delegate::factory()->claimed()->create();

    $this->actingAs($user)
        ->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.delegatesCount', 2),
        );
});

it('shares no claimed delegates with guests', function () {
    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.delegatesCount', 0),
        );
});
