<?php

declare(strict_types=1);

namespace App\Data;

use Elliptic\EC;
use Throwable;

/**
 * A signature pasted by the user, either as the bare hex value or as the full
 * JSON that ARK Vault produces (`{"message", "signatory", "signature"}`).
 * Signatures are ECDSA (secp256k1) over the SHA-256 hash of the message,
 * matching ARK Core's `Crypto.Message.sign`.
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

        if (! ctype_xdigit($this->signature) || ! ctype_xdigit($publicKey)) {
            return false;
        }

        try {
            return new EC('secp256k1')
                ->keyFromPublic($publicKey, 'hex')
                ->verify(hash('sha256', $message), $this->signature);
        } catch (Throwable) {
            return false;
        }
    }
}
