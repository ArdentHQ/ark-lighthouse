<?php

declare(strict_types=1);

use ArkEcosystem\Crypto\Identities\Address;
use ArkEcosystem\Crypto\Identities\PrivateKey;
use ArkEcosystem\Crypto\Networks\Testnet;
use Tests\Fixtures\TestValidator;

it('derives the public key and ARK address of each validator from its passphrase', function (TestValidator $validator) {
    expect(PrivateKey::fromPassphrase($validator->passphrase())->getPublicKey()->getHex())->toBe($validator->publicKey())
        ->and(Address::fromPassphrase($validator->passphrase(), Testnet::new()))->toBe($validator->arkAddress());
})->with(TestValidator::cases());

it('leaves out the username when asked for an unnamed validator', function () {
    expect(TestValidator::Alpha->attributes(withUsername: false))->toBe([
        'username' => null,
        'address' => TestValidator::Alpha->address(),
        'public_key' => TestValidator::Alpha->publicKey(),
    ]);
});
