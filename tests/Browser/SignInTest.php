<?php

declare(strict_types=1);

it('signs a seeded user in and lands them on the dashboard', function (int $width): void {
    signInAs($width, 'user@example.com')
        ->assertPathIs('/dashboard')
        ->assertTitleContains('Dashboard')
        ->assertNoJavaScriptErrors();
})->with('widths');

it('signs a seeded admin in and lands them on the admin overview', function (int $width): void {
    signInAs($width, 'rok@ardenthq.com')
        ->assertPathIs('/admin')
        ->assertTitleContains('Overview')
        ->assertNoJavaScriptErrors();
})->with('widths');

it('keeps a seeded user who is not an admin off the admin overview', function (int $width): void {
    signInAs($width, 'user@example.com')
        ->navigate(route('admin.overview'))
        ->assertSee('403');
})->with('widths');
