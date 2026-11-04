<?php

declare(strict_types=1);

use App\Data\SignedMessage;

const CLAIM_MESSAGE = 'ark-claim:boldninja:0xe67988410c1D14dd67D2090Ef5e787E9Fc26C5c0:1792155604';

const SIGNER_ADDRESS = '0xe67988410c1D14dd67D2090Ef5e787E9Fc26C5c0';

const OTHER_PRIVATE_KEY = 'a1b2c3d4e5f6a7b8c9d0e1f2a3b4c5d6e7f8a9b0c1d2e3f4a5b6c7d8e9f0a1b2';

it('verifies a signature produced by the ARK crypto SDK', function () {
    $signedMessage = SignedMessage::fromInput('0x2bdd0c58ff8a25f456065fb731c73308a25d0a09f351f23e3c7dd3882776d33d626b0cafc0b99dd7504b24f6ecd2e036a267c8e5e005f36dcbc03b2e33fa7fc31c');

    expect($signedMessage->verify('Hello, world!', '0x1E6747BEAa5B4076a6A98D735DF8c35a70D18Bdd'))->toBeTrue()
        ->and($signedMessage->verify('Hello, world?', '0x1E6747BEAa5B4076a6A98D735DF8c35a70D18Bdd'))->toBeFalse();
});

it('verifies a bare signature', function () {
    ['signature' => $signature] = signArkMessage(CLAIM_MESSAGE);

    expect(SignedMessage::fromInput("  0x{$signature}\n")->verify(CLAIM_MESSAGE, SIGNER_ADDRESS))->toBeTrue();
});

it('matches the address regardless of its checksum casing', function () {
    ['signature' => $signature] = signArkMessage(CLAIM_MESSAGE);

    expect(SignedMessage::fromInput($signature)->verify(CLAIM_MESSAGE, strtolower(SIGNER_ADDRESS)))->toBeTrue();
});

it('accepts a recovery id with or without the 27 offset', function () {
    ['signature' => $signature] = signArkMessage(CLAIM_MESSAGE);
    $recoveryId = hexdec(substr($signature, -2)) - 27;

    expect(SignedMessage::fromInput(substr($signature, 0, -2).sprintf('%02x', $recoveryId))->verify(CLAIM_MESSAGE, SIGNER_ADDRESS))->toBeTrue();
});

it('verifies the full JSON response from ARK Vault', function (string $signatory) {
    ['signature' => $signature] = signArkMessage(CLAIM_MESSAGE);

    $vaultResponse = json_encode([
        'message' => CLAIM_MESSAGE,
        'signatory' => $signatory,
        'signature' => '0x'.$signature,
    ], JSON_THROW_ON_ERROR);

    expect(SignedMessage::fromInput($vaultResponse)->verify(CLAIM_MESSAGE, SIGNER_ADDRESS))->toBeTrue();
})->with([
    'signed by address' => SIGNER_ADDRESS,
    'signed by public key' => '02a9e9ffca444eb13c0c544db53b90ee69bb4d14d5708c26ee11ff46149bded83c',
]);

it('accepts the signer under the keys used by other signers', function (string $signatoryField) {
    ['publicKey' => $publicKey, 'signature' => $signature] = signArkMessage(CLAIM_MESSAGE);

    $input = json_encode([
        'message' => CLAIM_MESSAGE,
        $signatoryField => $publicKey,
        'signature' => $signature,
    ], JSON_THROW_ON_ERROR);

    expect(SignedMessage::fromInput($input)->verify(CLAIM_MESSAGE, SIGNER_ADDRESS))->toBeTrue();
})->with(['address', 'publicKey', 'publickey']);

it('rejects a signature for a different message', function () {
    ['signature' => $signature] = signArkMessage('ark-claim:other:0x0:1792155604');

    expect(SignedMessage::fromInput($signature)->verify(CLAIM_MESSAGE, SIGNER_ADDRESS))->toBeFalse();
});

it('rejects a signature made with a different key', function () {
    ['signature' => $signature] = signArkMessage(CLAIM_MESSAGE, privateKey: OTHER_PRIVATE_KEY);

    expect(SignedMessage::fromInput($signature)->verify(CLAIM_MESSAGE, SIGNER_ADDRESS))->toBeFalse();
});

it('rejects Vault JSON that signed another message', function () {
    ['signature' => $signature] = signArkMessage(CLAIM_MESSAGE);

    $input = json_encode([
        'message' => 'ark-claim:other:0x0:1792155604',
        'signatory' => SIGNER_ADDRESS,
        'signature' => $signature,
    ], JSON_THROW_ON_ERROR);

    expect(SignedMessage::fromInput($input)->verify(CLAIM_MESSAGE, SIGNER_ADDRESS))->toBeFalse();
});

it('rejects Vault JSON that names another signatory', function (string $signatory) {
    ['signature' => $signature] = signArkMessage(CLAIM_MESSAGE);

    $input = json_encode([
        'message' => CLAIM_MESSAGE,
        'signatory' => $signatory,
        'signature' => $signature,
    ], JSON_THROW_ON_ERROR);

    expect(SignedMessage::fromInput($input)->verify(CLAIM_MESSAGE, SIGNER_ADDRESS))->toBeFalse();
})->with([
    'another address' => '0xbb48b4d059D901F0CE1325d1A37f9E14C6634499',
    'another public key' => '025877220aaae6e54a6f974602d5995c0fe24a3ea7ddabd8644bec795b9da00743',
    'not a key' => 'boldninja',
]);

it('rejects input that is not a signature', function (string $input) {
    expect(SignedMessage::fromInput($input)->verify(CLAIM_MESSAGE, SIGNER_ADDRESS))->toBeFalse();
})->with([
    'not hex' => 'not-a-signature',
    'too short' => 'deadbeef',
    'DER encoded ECDSA' => '3045022100c17c9158f8c7f82faeabd2c514da1a3936a7ae2762cff56245327bfe521415f8022071242b92f50f07e037b6d668757bb88b8fbe9d66ae48e8eaa3b3ffddcdfb2242',
    'invalid recovery id' => str_repeat('1', 128).'1d',
    'no point to recover' => str_repeat('f', 128).'1b',
    'JSON without a signature' => '{"message": "'.CLAIM_MESSAGE.'"}',
    'JSON with a non-string signature' => '{"signature": 3045}',
]);
