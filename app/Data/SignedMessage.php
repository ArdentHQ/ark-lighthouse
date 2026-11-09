<?php

declare(strict_types=1);

namespace App\Data;

use App\Networks\Network;

/**
 * A signature pasted by the user, either as the bare value or in the format
 * this network's wallets export.
 * The signature is checked by the network this deployment runs on.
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
        $parsed = app(Network::class)->signer()->signatureFromInput($input);

        return new self(
            signature: $parsed['signature'],
            message: $parsed['message'],
            publicKey: $parsed['publicKey'],
        );
    }

    /**
     * Determine whether the signature proves the public key's owner signed the message.
     * A message or public key embedded in the pasted input must match the expected values.
     */
    public function verify(string $message, string $publicKey): bool
    {
        if ($this->message !== null && $this->message !== $message) {
            return false;
        }

        if ($this->publicKey !== null && strcasecmp($this->publicKey, $publicKey) !== 0) {
            return false;
        }

        return app(Network::class)->signer()->verify($message, $publicKey, $this->signature);
    }
}
