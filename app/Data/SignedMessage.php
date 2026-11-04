<?php

declare(strict_types=1);

namespace App\Data;

use ArkEcosystem\Crypto\Utils\Message;
use Exception;

/**
 * A signature pasted by the user, either as the bare hex value or as the full
 * JSON that ARK Vault produces (`{"message", "signatory", "signature"}`).
 * The signature is an Ethereum style `personal_sign` signature (`r`, `s` and
 * `v` over the Keccak-256 hash of the prefixed message), checked with the ARK
 * crypto package.
 */
readonly class SignedMessage
{
    /**
     * The crypto package slices `r`, `s` and `v` by position and expects `v`
     * to carry the 27 offset, so anything else is rejected up front.
     */
    private const string SIGNATURE_PATTERN = '/^[0-9a-f]{128}(1b|1c)$/i';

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

        $signature = str_starts_with(strtolower($this->signature), '0x') ? substr($this->signature, 2) : $this->signature;

        if (preg_match(self::SIGNATURE_PATTERN, $signature) !== 1) {
            return false;
        }

        try {
            return Message::new([
                'publicKey' => $publicKey,
                'signature' => $signature,
                'message' => $message,
            ])->verify();
        } catch (Exception) {
            return false;
        }
    }
}
