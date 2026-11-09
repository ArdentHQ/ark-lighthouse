<?php

declare(strict_types=1);

use App\Networks\CoreNetwork;
use App\Networks\Crypto\CoreSigner;
use App\Networks\Network;

const CORE_NETWORK_PUBLIC_KEY = '029b247dc939c62b8447e0654bb67a59dd1b050485afa7979b43fd9e803214951f';

it('binds the core network', function () {
    expect(app(Network::class))->toBeInstanceOf(CoreNetwork::class);
});

it('names validators and the node software', function () {
    $network = new CoreNetwork;

    expect($network->delegateTerm())->toBe('delegate')
        ->and($network->delegateTerms())->toBe('delegates')
        ->and($network->nodeSoftwareName())->toBe('Core');
});

it('lets the deployment override each profile value', function () {
    config()->set('networks.overrides', [
        'delegate_term' => 'validator',
        'delegate_terms' => 'validators',
        'software_name' => 'Mainsail',
        'address_pattern' => '/^0x[0-9a-fA-F]{40}$/',
    ]);

    $network = new CoreNetwork;

    expect($network->delegateTerm())->toBe('validator')
        ->and($network->delegateTerms())->toBe('validators')
        ->and($network->nodeSoftwareName())->toBe('Mainsail')
        ->and($network->addressPattern())->toBe('/^0x[0-9a-fA-F]{40}$/');
});

it('keeps the profile value when an override is empty', function () {
    config()->set('networks.overrides.delegate_term', '');

    expect((new CoreNetwork)->delegateTerm())->toBe('delegate');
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

it('signs and verifies through the core signer', function () {
    expect((new CoreNetwork)->signer())->toBeInstanceOf(CoreSigner::class);
});

it('matches core addresses and nothing else', function () {
    $pattern = (new CoreNetwork)->addressPattern();

    expect('AGritegCiJt9daNfZZutz1iAfxa9PSYdia')->toMatch($pattern)
        ->and('D6DwnQmDga8HMcMGjWF8Ntcg5VNkPXVaD1')->not->toMatch($pattern)
        ->and('0x21A335Ee89dA04dbAD6D6EccBA07957a45d689EC')->not->toMatch($pattern);
});
