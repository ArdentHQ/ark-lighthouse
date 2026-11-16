<?php

declare(strict_types=1);

use App\Networks\Address\MainsailAddress;

const MAINSAIL_ADDRESS_PUBLIC_KEY = '029b247dc939c62b8447e0654bb67a59dd1b050485afa7979b43fd9e803214951f';

it('accepts mainnet and testnet webhooks', function () {
    expect((new MainsailAddress)->webhookNetworks())->toBe([11811, 11812]);
});

it('derives the same address on every chain a webhook arrived on', function (?int $webhookNetwork) {
    expect((new MainsailAddress)->fromPublicKey(MAINSAIL_ADDRESS_PUBLIC_KEY, $webhookNetwork))
        ->toBe('0x21A335Ee89dA04dbAD6D6EccBA07957a45d689EC');
})->with([
    'mainnet' => [11811],
    'testnet' => [11812],
    'none given' => [null],
]);

it('matches mainsail addresses and nothing else', function () {
    $address = new MainsailAddress;

    expect($address->matches('0x21A335Ee89dA04dbAD6D6EccBA07957a45d689EC'))->toBeTrue()
        ->and($address->matches('AGritegCiJt9daNfZZutz1iAfxa9PSYdia'))->toBeFalse()
        ->and($address->matches('0x21A335Ee89dA04dbAD6D6EccBA07957a45d689E'))->toBeFalse();
});

it('makes random addresses that match the mainsail format', function () {
    $address = new MainsailAddress;

    expect($address->matches($address->randomAddress()))->toBeTrue()
        ->and($address->randomAddress())->not->toBe($address->randomAddress());
});
