<?php

declare(strict_types=1);

namespace App\Networks\Crypto;

use ArkEcosystem\Crypto\Utils\Message;
use InvalidArgumentException;

/**
 * The Mainsail signing behaviour: the Ethereum style personal_sign signature
 * over the message, with compressed secp256k1 public keys.
 */
final class MainsailSigner implements MessageSigner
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
            return Message::new([
                'publicKey' => $publicKey,
                'signature' => $signature,
                'message' => $message,
            ])->verify();
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    public function publicKeyPattern(): string
    {
        return self::PUBLIC_KEY_PATTERN;
    }

    /**
     * Mainsail wallets export a pasted signature in the same shapes as Core
     * wallets, so the Core reader handles both.
     *
     * @return array{signature: string, message: string|null, publicKey: string|null}
     */
    public function signatureFromInput(string $input): array
    {
        return new CoreSigner()->signatureFromInput($input);
    }
}
