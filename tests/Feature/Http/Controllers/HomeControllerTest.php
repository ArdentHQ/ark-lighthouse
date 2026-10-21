<?php

declare(strict_types=1);

use App\Models\Delegate;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

it('should list 25 delegates per page by default', function () {
    Delegate::factory()->count(30)->create();

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('welcome')
            ->has('delegates.data', 25)
            ->where('delegates.meta.total', 30)
            ->where('delegates.meta.per_page', 25)
            ->where('perPageOptions', [10, 25, 50])
            ->where('direction', 'asc'),
        );
});

it('should list the requested number of delegates per page', function (int $perPage) {
    Delegate::factory()->count(60)->create();

    $this->get(route('home', ['per_page' => $perPage]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('delegates.data', $perPage)
            ->where('delegates.meta.per_page', $perPage),
        );
})->with([
    'ten' => 10,
    'fifty' => 50,
]);

it('should fall back to 25 delegates per page for an unsupported page size', function () {
    Delegate::factory()->count(30)->create();

    $this->get(route('home', ['per_page' => 1000]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('delegates.data', 25)
            ->where('delegates.meta.per_page', 25),
        );
});

it('should order delegates by rank with resigned delegates last', function () {
    Delegate::factory()->resigned()->create(['username' => 'resigned']);
    Delegate::factory()->create(['username' => 'second', 'rank' => 2]);
    Delegate::factory()->create(['username' => 'first', 'rank' => 1]);

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('delegates.data.0.username', 'first')
            ->where('delegates.data.1.username', 'second')
            ->where('delegates.data.2.username', 'resigned'),
        );
});

it('should order delegates by descending rank with resigned delegates last', function () {
    Delegate::factory()->resigned()->create(['username' => 'resigned']);
    Delegate::factory()->create(['username' => 'second', 'rank' => 2]);
    Delegate::factory()->create(['username' => 'first', 'rank' => 1]);

    $this->get(route('home', ['direction' => 'desc']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('direction', 'desc')
            ->where('delegates.data.0.username', 'second')
            ->where('delegates.data.1.username', 'first')
            ->where('delegates.data.2.username', 'resigned'),
        );
});

it('should fall back to ascending rank for an unsupported sort direction', function () {
    Delegate::factory()->create(['username' => 'second', 'rank' => 2]);
    Delegate::factory()->create(['username' => 'first', 'rank' => 1]);

    $this->get(route('home', ['direction' => 'sideways']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('direction', 'asc')
            ->where('delegates.data.0.username', 'first'),
        );
});

it('should expose the delegate details needed by the table', function () {
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 51);
    Delegate::factory()->create([
        'username' => 'alpha',
        'address' => 'AKdr5d9AMEnsKYxpDcoHdyyjSCKVx3r9Nj',
        'public_key' => '020431436cf94f3c6a6ba566fe9e42678db8486590c732ca6c3803a10a86f50b92',
        'rank' => 1,
    ]);

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('delegates.data.0', [
                'username' => 'alpha',
                'address' => 'AKdr5d9AMEnsKYxpDcoHdyyjSCKVx3r9Nj',
                'rank' => 1,
                'status' => 'active',
                'explorer_url' => 'https://live.arkscan.io/addresses/AKdr5d9AMEnsKYxpDcoHdyyjSCKVx3r9Nj',
                'is_claimed' => false,
            ]),
        );
});

it('should keep the page size and direction in the pagination links', function () {
    Delegate::factory()->count(20)->create();

    $this->get(route('home', ['per_page' => 10, 'direction' => 'desc']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('delegates.links.next', route('home', ['per_page' => 10, 'direction' => 'desc', 'page' => 2])),
        );
});
