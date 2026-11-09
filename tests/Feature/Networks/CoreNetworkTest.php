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

it('verifies a DER encoded ECDSA signature', function () {
    expect((new CoreNetwork)->verifySignature(
        'ark-claim:test:ADDR:1792155604',
        '034151a3ec46b5670a682b0a63394f863587d1bc97483b1b6c70eb58e7f0aed192',
        '3045022100c17c9158f8c7f82faeabd2c514da1a3936a7ae2762cff56245327bfe521415f8022071242b92f50f07e037b6d668757bb88b8fbe9d66ae48e8eaa3b3ffddcdfb2242',
    ))->toBeTrue();
});

it('verifies a schnorr signature the way ARK Vault signs messages', function () {
    $message = 'ark-claim:boldninja:ARMy9u1XvrZ124JzQq3oeJpjmBEnYkyU7D:1792155604';
    $publicKey = '02a9e9ffca444eb13c0c544db53b90ee69bb4d14d5708c26ee11ff46149bded83c';
    $signature = '6d692a28909b59d7b28a52ff6a64f5854e4749ef120781e541553377be9fbf761634f03c58c7f942c2a79104e3a9eb33c025de0c56d7549680d8314a4dfdb517';

    expect((new CoreNetwork)->verifySignature($message, $publicKey, $signature))->toBeTrue()
        ->and((new CoreNetwork)->verifySignature($message.'0', $publicKey, $signature))->toBeFalse();
});

it('signs a message the network can verify', function () {
    $signed = (new CoreNetwork)->signMessage('ark-claim:test', 'lighthouse core network');

    expect((new CoreNetwork)->verifySignature('ark-claim:test', $signed['publicKey'], $signed['signature']))->toBeTrue();
});

it('matches core addresses and nothing else', function () {
    $pattern = (new CoreNetwork)->addressPattern();

    expect('AGritegCiJt9daNfZZutz1iAfxa9PSYdia')->toMatch($pattern)
        ->and('D6DwnQmDga8HMcMGjWF8Ntcg5VNkPXVaD1')->not->toMatch($pattern)
        ->and('0x21A335Ee89dA04dbAD6D6EccBA07957a45d689EC')->not->toMatch($pattern);
});
