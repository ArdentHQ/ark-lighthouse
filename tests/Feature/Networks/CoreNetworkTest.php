<?php

declare(strict_types=1);

use App\Networks\Address\CoreAddress;
use App\Networks\CoreNetwork;
use App\Networks\Crypto\CoreSigner;
use App\Networks\Network;

beforeEach(function () {
    $this->skipUnlessNetworkProfileIs('core');
});

it('binds the core network', function () {
    expect(app(Network::class))->toBeInstanceOf(CoreNetwork::class);
});

it('names validators and the node software', function () {
    $network = new CoreNetwork;

    expect($network->delegateTermSingular())->toBe('delegate')
        ->and($network->delegateTermPlural())->toBe('delegates')
        ->and($network->nodeSoftwareName())->toBe('Core');
});

it('lets the deployment override each profile value', function () {
    config()->set('networks.overrides', [
        'delegate_term_singular' => 'validator',
        'delegate_term_plural' => 'validators',
        'software_name' => 'Mainsail',
    ]);

    $network = new CoreNetwork;

    expect($network->delegateTermSingular())->toBe('validator')
        ->and($network->delegateTermPlural())->toBe('validators')
        ->and($network->nodeSoftwareName())->toBe('Mainsail');
});

it('keeps the profile value when an override is empty', function () {
    config()->set('networks.overrides.delegate_term_singular', '');

    expect((new CoreNetwork)->delegateTermSingular())->toBe('delegate');
});

it('gives core addresses', function () {
    expect((new CoreNetwork)->address())->toBeInstanceOf(CoreAddress::class);
});

it('builds the claim message from the configured prefix', function () {
    config()->set('services.ark.claim_message_prefix', 'ark-claim');

    expect((new CoreNetwork)->claimMessage('ADDR', 1792155604))
        ->toBe('ark-claim:ADDR:1792155604');
});

it('signs and verifies through the core signer', function () {
    expect((new CoreNetwork)->signer())->toBeInstanceOf(CoreSigner::class);
});
