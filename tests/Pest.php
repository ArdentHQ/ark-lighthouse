<?php

use ArkEcosystem\Crypto\Identities\PrivateKey;
use ArkEcosystem\Crypto\Utils\Hash;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/**
 * Sign a message the way ARK Core and ARK Vault do: ECDSA (secp256k1) over the
 * SHA-256 hash of the message, DER encoded as hex.
 *
 * @return array{publicKey: string, signature: string}
 */
function signArkMessage(string $message, string $privateKey = 'c1d4e5f6a7b8c9d0e1f2a3b4c5d6e7f8a9b0c1d2e3f4a5b6c7d8e9f0a1b2c3d4'): array
{
    $key = PrivateKey::fromHex($privateKey);

    return [
        'publicKey' => $key->getPublicKey()->getHex(),
        'signature' => $key->sign(Hash::sha256($message))->getHex(),
    ];
}
