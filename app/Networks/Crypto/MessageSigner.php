<?php

declare(strict_types=1);

namespace App\Networks\Crypto;

/**
 * The signing behaviour that differs between the networks this application can
 * run on.
 *
 * A deployment gets one implementation through its network, so the rest of the
 * application never names a crypto package.
 */
interface MessageSigner
{
    /**
     * Sign a message with the passphrase the way this network's wallets do.
     *
     * @return array{publicKey: string, signature: string}
     */
    public function sign(string $message, string $passphrase): array;

    /**
     * Whether the signature proves the public key's owner signed the message.
     */
    public function verify(string $message, string $publicKey, string $signature): bool;

    /**
     * The pattern a public key on this network matches, as a delimited regex.
     */
    public function publicKeyPattern(): string;

    /**
     * Read a signature pasted by the user in the format this network's wallets
     * export.
     *
     * @return array{signature: string, message: string|null, publicKey: string|null}
     */
    public function signatureFromInput(string $input): array;
}
