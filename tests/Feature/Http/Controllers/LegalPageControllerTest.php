<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;

it('renders the legal page with the app domain filled in', function (string $routeName, string $title, string $heading) {
    config(['app.url' => 'https://lighthouse.example.com']);

    $this->get(route($routeName))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('legal')
            ->where('title', $title)
            ->where('contentHtml', fn (string $html) => str_contains($html, $heading)
                && str_contains($html, 'lighthouse.example.com')
                && ! str_contains($html, '[DOMAIN]')),
        );
})->with([
    'terms' => ['terms', 'Terms of Service', '<h2>1. About these terms</h2>'],
    'privacy' => ['privacy', 'Privacy Policy', '<h2>Who we are</h2>'],
]);

it('renders the privacy policy tables', function () {
    $this->get(route('privacy'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('contentHtml', fn (string $html) => substr_count($html, '<div class="table-wrapper"><table>') === 3
                && substr_count($html, '</table></div>') === 3),
        );
});
