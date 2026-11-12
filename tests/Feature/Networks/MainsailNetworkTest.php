<?php

declare(strict_types=1);

use App\Networks\Address\MainsailAddress;
use App\Networks\Crypto\MainsailSigner;
use App\Networks\MainsailNetwork;
use App\Networks\Network;

it('binds the mainsail network', function () {
    expect(app(Network::class))->toBeInstanceOf(MainsailNetwork::class);
});

it('names validators and the node software', function () {
    $network = new MainsailNetwork;

    expect($network->delegateTermSingular())->toBe('validator')
        ->and($network->delegateTermPlural())->toBe('validators')
        ->and($network->nodeSoftwareName())->toBe('Mainsail');
});

it('lets the deployment override each profile value', function () {
    config()->set('networks.overrides', [
        'delegate_term_singular' => 'delegate',
        'delegate_term_plural' => 'delegates',
        'software_name' => 'Core',
    ]);

    $network = new MainsailNetwork;

    expect($network->delegateTermSingular())->toBe('delegate')
        ->and($network->delegateTermPlural())->toBe('delegates')
        ->and($network->nodeSoftwareName())->toBe('Core');
});

it('keeps the profile value when an override is empty', function () {
    config()->set('networks.overrides.delegate_term_singular', '');

    expect((new MainsailNetwork)->delegateTermSingular())->toBe('validator');
});

it('gives mainsail addresses', function () {
    expect((new MainsailNetwork)->address())->toBeInstanceOf(MainsailAddress::class);
});

it('builds the claim message from the configured prefix', function () {
    config()->set('services.ark.claim_message_prefix', 'mainsail-claim');

    expect((new MainsailNetwork)->claimMessage('ADDR', 1792155604))
        ->toBe('mainsail-claim:ADDR:1792155604');
});

it('signs and verifies through the mainsail signer', function () {
    expect((new MainsailNetwork)->signer())->toBeInstanceOf(MainsailSigner::class);
});
