<?php

declare(strict_types=1);

namespace App\Networks\Crypto;

use ArkEcosystem\Crypto\Identities\PublicKey;
use ArkEcosystem\Crypto\Utils\Hash;
use ArkEcosystem\Crypto\Utils\Message;
use InvalidArgumentException;

/**
 * The ARK Core signing behaviour: Schnorr or DER encoded ECDSA over a SHA-256
 * digest, with compressed secp256k1 public keys.
 */
final class CoreSigner implements MessageSigner
{
    private const string PUBLIC_KEY_PATTERN = '/^0[2-3][0-9a-fA-F]{64}$/';

    /**
     * @return array{publicKey: string, signature: string}
     */
    public function sign(string $message, string $passphrase): array
    {
        $signed = Message::sign($message, $passphrase);

        return ['publicKey' => $signed->publicKey, 'signature' => $signed->signature];
    }

    public function verify(string $message, string $publicKey, string $signature): bool
    {
        try {
            return PublicKey::fromHex($publicKey)->verifySchnorrOrECDSA(Hash::sha256($message), $signature);
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    public function publicKeyPattern(): string
    {
        return self::PUBLIC_KEY_PATTERN;
    }
}
