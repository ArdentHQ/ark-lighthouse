<?php

use App\Models\Delegate;
use App\Models\User;
use App\Networks\Network;
use Inertia\Testing\AssertableInertia as Assert;

it('shares the terms of the deployed network', function () {
    $network = app(Network::class);

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('network', [
                'singular' => $network->delegateTermSingular(),
                'plural' => $network->delegateTermPlural(),
                'software' => $network->nodeSoftwareName(),
            ]),
        );
});

it('shares the terms of the bound network', function () {
    $network = Mockery::mock(Network::class);
    $network->shouldReceive('delegateTermSingular')->andReturn('delegate');
    $network->shouldReceive('delegateTermPlural')->andReturn('delegates');
    $network->shouldReceive('nodeSoftwareName')->andReturn('Mainsail');
    $this->app->instance(Network::class, $network);

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('network', [
                'singular' => 'delegate',
                'plural' => 'delegates',
                'software' => 'Mainsail',
            ]),
        );
});

it('shares the configured wallet links for signing the claim message', function () {
    config([
        'services.ark.vault.url' => 'https://wallet.test',
        'services.ark.vault.sign_message_guide_url' => 'https://wallet.test/guides/sign-message',
    ]);

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('arkVault', [
                'url' => 'https://wallet.test',
                'signMessageGuideUrl' => 'https://wallet.test/guides/sign-message',
            ]),
        );
});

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
