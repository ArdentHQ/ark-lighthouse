<?php

declare(strict_types=1);

use App\Networks\Address\CoreAddress;

beforeEach(function () {
    $this->skipUnlessNetworkProfileIs('core');
});

const CORE_ADDRESS_PUBLIC_KEY = '029b247dc939c62b8447e0654bb67a59dd1b050485afa7979b43fd9e803214951f';

it('accepts mainnet and devnet webhooks', function () {
    expect((new CoreAddress)->webhookNetworks())->toBe([23, 30]);
});

it('derives the webhook address on the network it was sent on', function (int $webhookNetwork, string $address) {
    expect((new CoreAddress)->fromPublicKey(CORE_ADDRESS_PUBLIC_KEY, $webhookNetwork))->toBe($address);
})->with([
    'mainnet' => [23, 'AGritegCiJt9daNfZZutz1iAfxa9PSYdia'],
    'devnet' => [30, 'D6DwnQmDga8HMcMGjWF8Ntcg5VNkPXVaD1'],
]);

it('derives the mainnet address when no webhook network is given', function () {
    expect((new CoreAddress)->fromPublicKey(CORE_ADDRESS_PUBLIC_KEY))->toBe('AGritegCiJt9daNfZZutz1iAfxa9PSYdia');
});

it('matches core addresses and nothing else', function () {
    $address = new CoreAddress;

    expect($address->matches('AGritegCiJt9daNfZZutz1iAfxa9PSYdia'))->toBeTrue()
        ->and($address->matches('D6DwnQmDga8HMcMGjWF8Ntcg5VNkPXVaD1'))->toBeFalse()
        ->and($address->matches('0x21A335Ee89dA04dbAD6D6EccBA07957a45d689EC'))->toBeFalse();
});

it('makes random addresses that match the core format', function () {
    $address = new CoreAddress;

    expect($address->matches($address->randomAddress()))->toBeTrue()
        ->and($address->randomAddress())->not->toBe($address->randomAddress());
});
