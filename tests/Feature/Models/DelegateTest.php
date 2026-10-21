<?php

declare(strict_types=1);

use App\Enums\DelegateStatus;
use App\Models\Delegate;

it('resolves the status from the rank and the size of the active set', function (array $attributes, DelegateStatus $status) {
    config(['services.ark.active_delegates' => 51]);

    expect(Delegate::factory()->make($attributes)->status())->toBe($status);
})->with([
    'top of the active set' => [['rank' => 1], DelegateStatus::Active],
    'last forging slot' => [['rank' => 51], DelegateStatus::Active],
    'first standby slot' => [['rank' => 52], DelegateStatus::Standby],
    'without a rank' => [['rank' => null], DelegateStatus::Standby],
    'resigned' => [['rank' => 3, 'is_resigned' => true], DelegateStatus::Resigned],
]);

it('links to the address on the configured explorer', function () {
    config(['services.ark.explorer_url' => 'https://test.arkscan.io/']);

    $delegate = Delegate::factory()->make(['address' => 'ARMy9u1XvrZ124JzQq3oeJpjmBEnYkyU7D']);

    expect($delegate->explorerUrl())->toBe('https://test.arkscan.io/addresses/ARMy9u1XvrZ124JzQq3oeJpjmBEnYkyU7D');
});
