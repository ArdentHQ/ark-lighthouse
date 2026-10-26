<?php

declare(strict_types=1);

use App\Data\SignedMessage;

const CLAIM_MESSAGE = 'ark-claim:boldninja:ARMy9u1XvrZ124JzQq3oeJpjmBEnYkyU7D:1792155604';

it('verifies a signature produced by the ARK Core crypto package', function () {
    $signedMessage = SignedMessage::fromInput('3045022100c17c9158f8c7f82faeabd2c514da1a3936a7ae2762cff56245327bfe521415f8022071242b92f50f07e037b6d668757bb88b8fbe9d66ae48e8eaa3b3ffddcdfb2242');

    expect($signedMessage->verify(
        'ark-claim:test:ADDR:1792155604',
        '034151a3ec46b5670a682b0a63394f863587d1bc97483b1b6c70eb58e7f0aed192',
    ))->toBeTrue();
});

it('verifies a bare signature', function () {
    ['publicKey' => $publicKey, 'signature' => $signature] = signArkMessage(CLAIM_MESSAGE);

    expect(SignedMessage::fromInput("  {$signature}\n")->verify(CLAIM_MESSAGE, $publicKey))->toBeTrue();
});

it('verifies the full JSON response from ARK Vault', function () {
    ['publicKey' => $publicKey, 'signature' => $signature] = signArkMessage(CLAIM_MESSAGE);

    $vaultResponse = json_encode([
        'message' => CLAIM_MESSAGE,
        'signatory' => $publicKey,
        'signature' => $signature,
    ], JSON_THROW_ON_ERROR);

    expect(SignedMessage::fromInput($vaultResponse)->verify(CLAIM_MESSAGE, $publicKey))->toBeTrue();
});

it('accepts the public key under the keys used by older signers', function (string $publicKeyField) {
    ['publicKey' => $publicKey, 'signature' => $signature] = signArkMessage(CLAIM_MESSAGE);

    $input = json_encode([
        'message' => CLAIM_MESSAGE,
        $publicKeyField => strtoupper($publicKey),
        'signature' => $signature,
    ], JSON_THROW_ON_ERROR);

    expect(SignedMessage::fromInput($input)->verify(CLAIM_MESSAGE, $publicKey))->toBeTrue();
})->with(['publicKey', 'publickey']);

it('rejects a signature for a different message', function () {
    ['publicKey' => $publicKey, 'signature' => $signature] = signArkMessage('ark-claim:other:ADDR:1792155604');

    expect(SignedMessage::fromInput($signature)->verify(CLAIM_MESSAGE, $publicKey))->toBeFalse();
});

it('rejects a signature made with a different key', function () {
    ['signature' => $signature] = signArkMessage(CLAIM_MESSAGE, privateKey: 'a1b2c3d4e5f6a7b8c9d0e1f2a3b4c5d6e7f8a9b0c1d2e3f4a5b6c7d8e9f0a1b2');
    ['publicKey' => $delegatePublicKey] = signArkMessage(CLAIM_MESSAGE);

    expect(SignedMessage::fromInput($signature)->verify(CLAIM_MESSAGE, $delegatePublicKey))->toBeFalse();
});

it('rejects Vault JSON that signed another message', function () {
    ['publicKey' => $publicKey, 'signature' => $signature] = signArkMessage(CLAIM_MESSAGE);

    $input = json_encode([
        'message' => 'ark-claim:other:ADDR:1792155604',
        'signatory' => $publicKey,
        'signature' => $signature,
    ], JSON_THROW_ON_ERROR);

    expect(SignedMessage::fromInput($input)->verify(CLAIM_MESSAGE, $publicKey))->toBeFalse();
});

it('rejects Vault JSON signed by another public key', function () {
    ['signature' => $signature] = signArkMessage(CLAIM_MESSAGE);

    $input = json_encode([
        'message' => CLAIM_MESSAGE,
        'signatory' => '02'.str_repeat('a', 64),
        'signature' => $signature,
    ], JSON_THROW_ON_ERROR);

    expect(SignedMessage::fromInput($input)->verify(CLAIM_MESSAGE, signArkMessage(CLAIM_MESSAGE)['publicKey']))->toBeFalse();
});

it('rejects input that is not a signature', function (string $input) {
    ['publicKey' => $publicKey] = signArkMessage(CLAIM_MESSAGE);

    expect(SignedMessage::fromInput($input)->verify(CLAIM_MESSAGE, $publicKey))->toBeFalse();
})->with([
    'not hex' => 'not-a-signature',
    'malformed DER' => 'deadbeef',
    'JSON without a signature' => '{"message": "'.CLAIM_MESSAGE.'"}',
    'JSON with a non-string signature' => '{"signature": 3045}',
]);

it('rejects a signature when the public key is not on the curve', function () {
    ['signature' => $signature] = signArkMessage(CLAIM_MESSAGE);

    expect(SignedMessage::fromInput($signature)->verify(CLAIM_MESSAGE, '02'.str_pad('5', 64, '0', STR_PAD_LEFT)))->toBeFalse();
});

it('verifies a schnorr signature produced the way ARK Vault signs messages', function () {
    $publicKey = '02a9e9ffca444eb13c0c544db53b90ee69bb4d14d5708c26ee11ff46149bded83c';
    $signature = '6d692a28909b59d7b28a52ff6a64f5854e4749ef120781e541553377be9fbf761634f03c58c7f942c2a79104e3a9eb33c025de0c56d7549680d8314a4dfdb517';

    $vaultResponse = json_encode([
        'message' => CLAIM_MESSAGE,
        'signatory' => $publicKey,
        'signature' => $signature,
    ], JSON_THROW_ON_ERROR);

    expect(SignedMessage::fromInput($signature)->verify(CLAIM_MESSAGE, $publicKey))->toBeTrue()
        ->and(SignedMessage::fromInput($vaultResponse)->verify(CLAIM_MESSAGE, $publicKey))->toBeTrue()
        ->and(SignedMessage::fromInput($signature)->verify(CLAIM_MESSAGE.'0', $publicKey))->toBeFalse();
});
