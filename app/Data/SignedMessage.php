<?php

declare(strict_types=1);

namespace App\Data;

use ArkEcosystem\Crypto\Identities\PublicKey;
use ArkEcosystem\Crypto\Utils\Hash;
use InvalidArgumentException;

/**
 * A signature pasted by the user, either as the bare hex value or as the full
 * JSON that ARK Vault produces (`{"message", "signatory", "signature"}`).
 * The signature is over the SHA-256 hash of the message and is either Schnorr
 * (64 bytes, what ARK Vault produces) or DER encoded ECDSA (ARK Core's
 * `Crypto.Message.sign`), both checked with the ARK crypto package.
 */
readonly class SignedMessage
{
    private function __construct(
        public string $signature,
        public ?string $message = null,
        public ?string $publicKey = null,
    ) {}

    public static function fromInput(string $input): self
    {
        $input = trim($input);

        /** @var mixed $decoded */
        $decoded = json_decode($input, true);

        if (! is_array($decoded)) {
            return new self($input);
        }

        $publicKey = $decoded['signatory'] ?? $decoded['publicKey'] ?? $decoded['publickey'] ?? null;

        return new self(
            signature: is_string($decoded['signature'] ?? null) ? $decoded['signature'] : '',
            message: is_string($decoded['message'] ?? null) ? $decoded['message'] : null,
            publicKey: is_string($publicKey) ? $publicKey : null,
        );
    }

    /**
     * Determine whether the signature proves the public key's owner signed the message.
     * A message or public key embedded in Vault's JSON must match the expected values.
     */
    public function verify(string $message, string $publicKey): bool
    {
        if ($this->message !== null && $this->message !== $message) {
            return false;
        }

        if ($this->publicKey !== null && strcasecmp($this->publicKey, $publicKey) !== 0) {
            return false;
        }

        try {
            return PublicKey::fromHex($publicKey)->verifySchnorrOrECDSA(Hash::sha256($message), $this->signature);
        } catch (InvalidArgumentException) {
            return false;
        }
    }
}
