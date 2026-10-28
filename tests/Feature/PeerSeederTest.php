<?php

declare(strict_types=1);

use App\Models\Peer;
use App\Models\Release;
use Database\Seeders\PeerSeeder;

it('should seed peers mostly on the latest published release', function () {
    Release::factory()->published()->create(['version' => '3.6.2']);

    $this->seed(PeerSeeder::class);

    expect(Peer::query()->count())->toBe(247)
        ->and(Peer::query()->where('version', '3.6.2')->count())->toBe(169);
});

it('should not seed without a published release', function () {
    Release::factory()->create();

    $this->seed(PeerSeeder::class);

    expect(Peer::query()->count())->toBe(0);
});

it('should not seed when peers exist', function () {
    Release::factory()->published()->create(['version' => '3.6.2']);
    Peer::factory()->create();

    $this->seed(PeerSeeder::class);

    expect(Peer::query()->count())->toBe(1);
});
