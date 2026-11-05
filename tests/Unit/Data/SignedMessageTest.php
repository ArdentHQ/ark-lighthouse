<?php

declare(strict_types=1);

use App\Data\SignedMessage;

const CLAIM_MESSAGE = 'ark-claim:boldninja:0xe67988410c1D14dd67D2090Ef5e787E9Fc26C5c0:1792155604';

it('verifies a signature produced by the ARK crypto package', function () {
    $signedMessage = SignedMessage::fromInput('0x2bdd0c58ff8a25f456065fb731c73308a25d0a09f351f23e3c7dd3882776d33d626b0cafc0b99dd7504b24f6ecd2e036a267c8e5e005f36dcbc03b2e33fa7fc31c');

    expect($signedMessage->verify(
        'Hello, world!',
        '0243333347c8cbf4e3cbc7a96964181d02a2b0c854faa2fef86b4b8d92afcf473d',
    ))->toBeTrue();
});

it('verifies a bare signature', function (string $prefix) {
    ['publicKey' => $publicKey, 'signature' => $signature] = signArkMessage(CLAIM_MESSAGE);

    expect(SignedMessage::fromInput("  {$prefix}{$signature}\n")->verify(CLAIM_MESSAGE, $publicKey))->toBeTrue();
})->with(['without a prefix' => '', 'with a 0x prefix' => '0x']);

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
    ['publicKey' => $publicKey, 'signature' => $signature] = signArkMessage('ark-claim:other:0x0:1792155604');

    expect(SignedMessage::fromInput($signature)->verify(CLAIM_MESSAGE, $publicKey))->toBeFalse();
});

it('rejects a signature made with a different key', function () {
    ['signature' => $signature] = signArkMessage(CLAIM_MESSAGE, passphrase: 'lighthouse other delegate');
    ['publicKey' => $delegatePublicKey] = signArkMessage(CLAIM_MESSAGE);

    expect(SignedMessage::fromInput($signature)->verify(CLAIM_MESSAGE, $delegatePublicKey))->toBeFalse();
});

it('rejects Vault JSON that signed another message', function () {
    ['publicKey' => $publicKey, 'signature' => $signature] = signArkMessage(CLAIM_MESSAGE);

    $input = json_encode([
        'message' => 'ark-claim:other:0x0:1792155604',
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
    'too short' => 'deadbeef',
    'DER encoded ECDSA' => '3045022100c17c9158f8c7f82faeabd2c514da1a3936a7ae2762cff56245327bfe521415f8022071242b92f50f07e037b6d668757bb88b8fbe9d66ae48e8eaa3b3ffddcdfb2242',
    'well formed but not signed by the key' => str_repeat('1', 128).'1b',
    'JSON without a signature' => '{"message": "'.CLAIM_MESSAGE.'"}',
    'JSON with a non-string signature' => '{"signature": 3045}',
]);

it('accepts a recovery id without the 27 offset', function () {
    ['publicKey' => $publicKey, 'signature' => $signature] = signArkMessage(CLAIM_MESSAGE);
    $recoveryId = str_pad(dechex(hexdec(substr($signature, -2)) - 27), 2, '0', STR_PAD_LEFT);

    expect(SignedMessage::fromInput(substr($signature, 0, -2).$recoveryId)->verify(CLAIM_MESSAGE, $publicKey))->toBeTrue();
});

it('rejects a signature when the public key is not on the curve', function () {
    ['signature' => $signature] = signArkMessage(CLAIM_MESSAGE);

    expect(SignedMessage::fromInput($signature)->verify(CLAIM_MESSAGE, '02'.str_pad('5', 64, '0', STR_PAD_LEFT)))->toBeFalse();
});
