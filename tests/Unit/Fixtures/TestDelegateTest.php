<?php

declare(strict_types=1);

use ArkEcosystem\Crypto\Identities\Address;
use ArkEcosystem\Crypto\Identities\PrivateKey;
use ArkEcosystem\Crypto\Networks\Testnet;
use Tests\Fixtures\TestDelegate;

it('derives the public key and ARK address of each delegate from its passphrase', function (TestDelegate $delegate) {
    expect(PrivateKey::fromPassphrase($delegate->passphrase())->getPublicKey()->getHex())->toBe($delegate->publicKey())
        ->and(Address::fromPassphrase($delegate->passphrase(), Testnet::new()))->toBe($delegate->arkAddress());
})->with(TestDelegate::cases());

it('leaves out the username when asked for an unnamed delegate', function () {
    expect(TestDelegate::Alpha->attributes(withUsername: false))->toBe([
        'username' => null,
        'address' => TestDelegate::Alpha->address(),
        'public_key' => TestDelegate::Alpha->publicKey(),
    ]);
});
