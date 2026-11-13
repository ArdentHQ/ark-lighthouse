<?php

declare(strict_types=1);

use App\Models\Delegate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

it('should observe delegate versions and report how many were observed', function () {
    $alpha = Delegate::factory()->create();
    $bravo = Delegate::factory()->create();
    Delegate::factory()->create();
    Storage::fake('local');
    Storage::disk(config()->string('services.ark.relay_log.disk'))->put(config()->string('services.ark.relay_log.path'), implode("\n", [
        '[2026-08-25 22:00:00.596] INFO: Received new block at height 36,942,437 with 0 transactions from 95.216.18.147',
        "[2026-08-25 22:00:00.599] DEBUG: Delegate {$alpha->username} ({$alpha->public_key}) allowed to forge block 36,942,437",
        '[2026-08-25 22:00:08.914] INFO: Received new block at height 36,942,438 with 0 transactions from 95.179.136.183',
        "[2026-08-25 22:00:08.915] DEBUG: Delegate {$bravo->username} ({$bravo->public_key}) allowed to forge block 36,942,438",
    ]));
    Http::preventStrayRequests();
    Http::fake([
        nodeUrl('peers?page=1&limit=100') => Http::response([
            'meta' => ['next' => null],
            'data' => [['ip' => '95.216.18.147', 'version' => '3.13.0']],
        ]),
    ]);

    $this->artisan('delegates:observe-versions')
        ->expectsOutputToContain('Observed 2 delegates with a single IP, 1 with a known version.')
        ->assertSuccessful();

    expect($alpha->fresh()->observed_version)->toBe('3.13.0');
});
