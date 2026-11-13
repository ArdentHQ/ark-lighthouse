<?php

declare(strict_types=1);

use App\Models\Delegate;
use App\Networks\Crypto\CoreSigner;

it('verifies a DER encoded ECDSA signature', function () {
    $this->skipUnlessNetworkProfileIs('core');

    expect((new CoreSigner)->verify(
        'ark-claim:test:ADDR:1792155604',
        '034151a3ec46b5670a682b0a63394f863587d1bc97483b1b6c70eb58e7f0aed192',
        '3045022100c17c9158f8c7f82faeabd2c514da1a3936a7ae2762cff56245327bfe521415f8022071242b92f50f07e037b6d668757bb88b8fbe9d66ae48e8eaa3b3ffddcdfb2242',
    ))->toBeTrue();
});

it('verifies a schnorr signature the way ARK Vault signs messages', function () {
    $this->skipUnlessNetworkProfileIs('core');

    $message = 'ark-claim:boldninja:ARMy9u1XvrZ124JzQq3oeJpjmBEnYkyU7D:1792155604';
    $publicKey = '02a9e9ffca444eb13c0c544db53b90ee69bb4d14d5708c26ee11ff46149bded83c';
    $signature = '6d692a28909b59d7b28a52ff6a64f5854e4749ef120781e541553377be9fbf761634f03c58c7f942c2a79104e3a9eb33c025de0c56d7549680d8314a4dfdb517';

    expect((new CoreSigner)->verify($message, $publicKey, $signature))->toBeTrue()
        ->and((new CoreSigner)->verify($message.'0', $publicKey, $signature))->toBeFalse();
});

it('signs a message it can verify', function () {
    $this->skipUnlessNetworkProfileIs('core');

    $signer = new CoreSigner;
    $signed = $signer->sign('ark-claim:test', 'lighthouse core network');

    expect($signed['publicKey'])->toMatch($signer->publicKeyPattern())
        ->and($signer->verify('ark-claim:test', $signed['publicKey'], $signed['signature']))->toBeTrue();
});

it('matches core public keys and nothing else', function () {
    $pattern = (new CoreSigner)->publicKeyPattern();

    expect('029b247dc939c62b8447e0654bb67a59dd1b050485afa7979b43fd9e803214951f')->toMatch($pattern)
        ->and('03A9E9FFCA444EB13C0C544DB53B90EE69BB4D14D5708C26EE11FF46149BDED83C')->toMatch($pattern)
        ->and('0x21A335Ee89dA04dbAD6D6EccBA07957a45d689EC')->not->toMatch($pattern)
        ->and('02a9e9ffca444eb13c0c544db53b90ee69bb4d14d5708c26ee11ff46149bded83')->not->toMatch($pattern);
});

it('builds factory public keys that match the pattern', function () {
    expect(Delegate::factory()->make()->public_key)->toMatch((new CoreSigner)->publicKeyPattern());
});

it('reads a bare pasted signature', function () {
    expect((new CoreSigner)->signatureFromInput("  deadbeef\n"))->toBe([
        'signature' => 'deadbeef',
        'message' => null,
        'publicKey' => null,
    ]);
});

it('reads the ARK Vault JSON and the older public key names', function () {
    $message = 'ark-claim:test:ADDR:1792155604';
    $publicKey = '034151a3ec46b5670a682b0a63394f863587d1bc97483b1b6c70eb58e7f0aed192';
    $signature = '3045022100c17c9158f8c7f82faeabd2c514da1a3936a7ae2762cff56245327bfe521415f8';

    expect((new CoreSigner)->signatureFromInput(json_encode([
        'message' => $message,
        'signatory' => $publicKey,
        'signature' => $signature,
    ], JSON_THROW_ON_ERROR)))->toBe([
        'signature' => $signature,
        'message' => $message,
        'publicKey' => $publicKey,
    ])
        ->and((new CoreSigner)->signatureFromInput('{"publicKey": "0341", "signature": "deadbeef"}'))->toBe([
            'signature' => 'deadbeef',
            'message' => null,
            'publicKey' => '0341',
        ])
        ->and((new CoreSigner)->signatureFromInput('{"publickey": "0342", "signature": "deadbeef"}'))->toBe([
            'signature' => 'deadbeef',
            'message' => null,
            'publicKey' => '0342',
        ]);
});
