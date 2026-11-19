<?php

declare(strict_types=1);

use App\Networks\Network;
use Illuminate\Support\Str;

it('shows a visitor the hero and the steps to claim a delegate', function (int $width): void {
    $network = app(Network::class);

    visitAt($width, route('home'))
        ->assertSee('Find Your '.Str::ucfirst($network->delegateTermSingular()))
        ->assertSee("Claim your {$network->delegateTermSingular()} to receive {$network->nodeSoftwareName()} update notices")
        ->assertSee('Confirm ownership')
        ->assertNoJavaScriptErrors();
})->with('widths');

it('lists a seeded delegate the visitor searches for', function (int $width): void {
    $page = visitAt($width, route('home'))
        ->assertDontSee('signable_two');

    $page->type('#delegates-search', 'signable_two')
        ->assertQueryStringHas('search', 'signable_two')
        ->assertSee('signable_two')
        ->assertSee('1 '.app(Network::class)->delegateTermSingular().' found')
        ->assertDontSee('signable_one')
        ->assertNoJavaScriptErrors();
})->with('widths');

it('tells the visitor when no delegate matches the search', function (int $width): void {
    visitAt($width, route('home'))
        ->type('#delegates-search', 'nobody-by-this-name')
        ->assertSee('No '.delegateTermPlural().' match "nobody-by-this-name"')
        ->assertNoJavaScriptErrors();
})->with('widths');

it('only links the visitor to pages that load', function (int $width): void {
    $page = visitAt($width, route('home'));

    /** @var list<string> $links */
    $links = $page->script('() => [...new Set([...document.querySelectorAll("a[href]")].map((link) => link.href))]');

    $appUrl = rtrim($page->url(), '/');
    $explorerUrl = config()->string('services.ark.explorer_url').'/addresses/';

    [$appLinks, $externalLinks] = collect($links)
        ->partition(fn (string $link): bool => Str::startsWith($link, $appUrl.'/') || $link === $appUrl);

    expect($appLinks)->not->toBeEmpty()
        ->and($externalLinks)->not->toBeEmpty()
        ->and($externalLinks)->each->toStartWith($explorerUrl);

    $brokenLinks = $appLinks
        ->mapWithKeys(fn (string $link): array => [
            $link => $this->followingRedirects()->get(Str::after($link, $appUrl) ?: '/')->status(),
        ])
        ->reject(fn (int $status): bool => $status === 200);

    expect($brokenLinks->all())->toBe([]);
})->with('widths');

it('takes the visitor to the login page from the header', function (int $width): void {
    visitAt($width, route('home'))
        ->click('Log In')
        ->assertPathIs('/login')
        ->assertNoJavaScriptErrors();
})->with('widths');
