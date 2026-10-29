<?php

declare(strict_types=1);

use App\Models\Delegate;
use Illuminate\Support\Facades\Http;

it('should sync delegates and report how many were synced', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://api.ark.io/api/node/configuration' => Http::response([
            'data' => ['constants' => ['activeDelegates' => 51]],
        ]),
        'https://api.ark.io/api/delegates?page=1&limit=100' => Http::response([
            'meta' => ['next' => null],
            'data' => [
                ['username' => 'alpha', 'address' => 'Aalphaaddress', 'publicKey' => '02alphapublickey', 'rank' => 1, 'isResigned' => false],
                ['username' => 'bravo', 'address' => 'Abravoaddress', 'publicKey' => '02bravopublickey', 'rank' => 2, 'isResigned' => false],
            ],
        ]),
    ]);

    $this->artisan('delegates:sync')
        ->expectsOutputToContain('Synced 2 delegates, 51 actively forging.')
        ->assertSuccessful();

    expect(Delegate::query()->pluck('username')->all())->toEqualCanonicalizing(['alpha', 'bravo']);
});
