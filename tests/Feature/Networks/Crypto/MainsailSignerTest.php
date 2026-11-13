<?php

declare(strict_types=1);

use App\Networks\Crypto\MainsailSigner;

it('signs a message it can verify', function () {
    $signer = new MainsailSigner;
    $signed = $signer->sign('mainsail-claim:test', 'lighthouse mainsail network');

    expect($signed['publicKey'])->toMatch($signer->publicKeyPattern())
        ->and($signer->verify('mainsail-claim:test', $signed['publicKey'], $signed['signature']))->toBeTrue();
});

it('rejects a signature over a different message', function () {
    $signer = new MainsailSigner;
    $signed = $signer->sign('mainsail-claim:test', 'lighthouse mainsail network');

    expect($signer->verify('mainsail-claim:other', $signed['publicKey'], $signed['signature']))->toBeFalse();
});

it('rejects a signature it cannot read instead of throwing', function () {
    expect((new MainsailSigner)->verify('mainsail-claim:test', 'not-a-public-key', 'not-a-signature'))
        ->toBeFalse();
});

it('matches compressed public keys and nothing else', function () {
    $pattern = (new MainsailSigner)->publicKeyPattern();

    expect('029b247dc939c62b8447e0654bb67a59dd1b050485afa7979b43fd9e803214951f')->toMatch($pattern)
        ->and('0x21A335Ee89dA04dbAD6D6EccBA07957a45d689EC')->not->toMatch($pattern);
});

it('reads a bare pasted signature', function () {
    expect((new MainsailSigner)->signatureFromInput("  deadbeef\n"))->toBe([
        'signature' => 'deadbeef',
        'message' => null,
        'publicKey' => null,
    ]);
});

it('reads the ARK Vault JSON', function () {
    $message = 'mainsail-claim:test:ADDR:1792155604';
    $publicKey = '034151a3ec46b5670a682b0a63394f863587d1bc97483b1b6c70eb58e7f0aed192';

    expect((new MainsailSigner)->signatureFromInput(json_encode([
        'message' => $message,
        'signatory' => $publicKey,
        'signature' => 'deadbeef',
    ], JSON_THROW_ON_ERROR)))->toBe([
        'signature' => 'deadbeef',
        'message' => $message,
        'publicKey' => $publicKey,
    ]);
});
