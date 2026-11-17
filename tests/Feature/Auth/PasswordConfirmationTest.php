<?php

use App\Models\User;

it('sends users from the confirm password screen to settings', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('password.confirm'))
        ->assertRedirect(route('settings.edit'));
});

it('password confirmation requires authentication', function () {
    $response = $this->get(route('password.confirm'));

    $response->assertRedirect(route('login'));
});
