<?php

declare(strict_types=1);

it('keeps a user on the login form with an error after a wrong password', function (int $width): void {
    visitAt($width, route('login'))
        ->type('email', 'user@example.com')
        ->type('password', 'not-the-password')
        ->press('@login-button')
        ->assertSee(__('auth.failed'))
        ->assertPathIs('/login')
        ->assertNoJavaScriptErrors();

    $this->assertGuest();
})->with('widths');

it('sends a guest who opens the dashboard to the login form', function (int $width): void {
    visitAt($width, route('dashboard'))
        ->assertPathIs('/login')
        ->assertSee('Welcome back')
        ->assertDontSee('Track releases');
})->with('widths');

it('puts the dashboard out of reach again once a user signs out', function (int $width): void {
    signInAs($width, 'user@example.com')
        ->assertPathIs('/dashboard')
        ->click('[aria-label="Log out"]')
        ->assertPathIs('/')
        ->assertSee('Log In')
        ->navigate(route('dashboard'))
        ->assertPathIs('/login')
        ->assertSee('Welcome back');
})->with('widths');
