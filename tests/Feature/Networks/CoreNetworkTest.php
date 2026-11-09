<?php

declare(strict_types=1);

use App\Networks\CoreNetwork;
use App\Networks\Network;

const CORE_NETWORK_PUBLIC_KEY = '029b247dc939c62b8447e0654bb67a59dd1b050485afa7979b43fd9e803214951f';

it('binds the core network', function () {
    expect(app(Network::class))->toBeInstanceOf(CoreNetwork::class);
});

it('names validators and the node software', function () {
    $network = new CoreNetwork;

    expect($network->validatorTerm())->toBe('delegate')
        ->and($network->validatorTerms())->toBe('delegates')
        ->and($network->nodeSoftwareName())->toBe('Core');
});

it('builds the claim message from the configured prefix', function () {
    config()->set('services.ark.claim_message_prefix', 'ark-claim');

    expect((new CoreNetwork)->claimMessage('ADDR', 1792155604))
        ->toBe('ark-claim:ADDR:1792155604');
});

it('accepts mainnet and devnet webhooks', function () {
    expect((new CoreNetwork)->webhookNetworks())->toBe([23, 30]);
});

it('derives the webhook address on the network it was sent on', function (int $webhookNetwork, string $address) {
    expect((new CoreNetwork)->addressFromPublicKey(CORE_NETWORK_PUBLIC_KEY, $webhookNetwork))->toBe($address);
})->with([
    'mainnet' => [23, 'AGritegCiJt9daNfZZutz1iAfxa9PSYdia'],
    'devnet' => [30, 'D6DwnQmDga8HMcMGjWF8Ntcg5VNkPXVaD1'],
]);

it('derives the mainnet address when no webhook network is given', function () {
    expect((new CoreNetwork)->addressFromPublicKey(CORE_NETWORK_PUBLIC_KEY))->toBe('AGritegCiJt9daNfZZutz1iAfxa9PSYdia');
});
