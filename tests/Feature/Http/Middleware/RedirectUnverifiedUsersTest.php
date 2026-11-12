<?php

use App\Models\Delegate;
use App\Models\User;
use Illuminate\Support\Facades\URL;

it('sends unverified users to the verify step of their latest claim', function (string $routeName) {
    $user = User::factory()->unverified()->create();
    $user->delegates()->attach(Delegate::factory()->create(), ['created_at' => now()->subDay()]);
    $latestDelegate = Delegate::factory()->create();
    $user->delegates()->attach($latestDelegate, ['created_at' => now()]);

    $this->actingAs($user)
        ->get(route($routeName))
        ->assertRedirect(route('delegates.claim.show', $latestDelegate));
})->with(['home', 'dashboard', 'delegates.index', 'verification.notice']);

it('sends unverified users away from the claim of another delegate', function () {
    $user = User::factory()->unverified()->create();
    $delegate = Delegate::factory()->claimed($user)->create();
    $otherDelegate = Delegate::factory()->create();

    $this->actingAs($user)
        ->get(route('delegates.claim.show', $otherDelegate))
        ->assertRedirect(route('delegates.claim.show', $delegate));
});

it('lets unverified users open settings to change their email', function () {
    $user = User::factory()->unverified()->create();
    Delegate::factory()->claimed($user)->create();

    $this->actingAs($user)->get(route('settings.edit'))->assertOk();
});

it('lets unverified users see the verify step of their claim', function () {
    $user = User::factory()->unverified()->create();
    $delegate = Delegate::factory()->claimed($user)->create();

    $this->actingAs($user)
        ->get(route('delegates.claim.show', $delegate))
        ->assertOk();
});

it('sends unverified users without a delegate to the verification prompt', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('verification.notice'));
    $this->actingAs($user)->get(route('verification.notice'))->assertOk();
});

it('lets unverified users open the verification link', function () {
    $user = User::factory()->unverified()->create();
    $delegate = Delegate::factory()->claimed($user)->create();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)],
    );

    $this->actingAs($user)
        ->get($verificationUrl)
        ->assertRedirect(route('delegates.claim.show', $delegate));

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

it('lets unverified users sign out', function () {
    $user = User::factory()->unverified()->create();
    Delegate::factory()->claimed($user)->create();

    $this->actingAs($user)->post(route('logout'))->assertRedirect();

    $this->assertGuest();
});

it('leaves json requests from the open page alone', function () {
    $user = User::factory()->unverified()->create();
    Delegate::factory()->claimed($user)->create();

    $this->actingAs($user)->getJson(route('notifications.index'))->assertOk();
});

it('lets verified users navigate freely', function () {
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create();

    $this->actingAs($user)->get(route('delegates.index'))->assertOk();
});

it('lets guests navigate freely', function () {
    $this->get(route('home'))->assertOk();
});
