<?php

declare(strict_types=1);

use App\Data\SignedMessage;
use Tests\Fixtures\TestDelegate;

const CLAIM_MESSAGE = 'ark-claim:boldninja:1792155604';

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
    ['publicKey' => $publicKey, 'signature' => $signature] = signArkMessage('ark-claim:other:1792155604');

    expect(SignedMessage::fromInput($signature)->verify(CLAIM_MESSAGE, $publicKey))->toBeFalse();
});

it('rejects a signature made with a different key', function () {
    ['signature' => $signature] = signArkMessage(CLAIM_MESSAGE, TestDelegate::Bravo);
    ['publicKey' => $delegatePublicKey] = signArkMessage(CLAIM_MESSAGE);

    expect(SignedMessage::fromInput($signature)->verify(CLAIM_MESSAGE, $delegatePublicKey))->toBeFalse();
});

it('rejects Vault JSON that signed another message', function () {
    ['publicKey' => $publicKey, 'signature' => $signature] = signArkMessage(CLAIM_MESSAGE);

    $input = json_encode([
        'message' => 'ark-claim:other:1792155604',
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
    'JSON without a signature' => '{"message": "'.CLAIM_MESSAGE.'"}',
    'JSON with a non-string signature' => '{"signature": 3045}',
]);

it('rejects a signature when the public key is not on the curve', function () {
    ['signature' => $signature] = signArkMessage(CLAIM_MESSAGE);

    expect(SignedMessage::fromInput($signature)->verify(CLAIM_MESSAGE, '02'.str_pad('5', 64, '0', STR_PAD_LEFT)))->toBeFalse();
});
