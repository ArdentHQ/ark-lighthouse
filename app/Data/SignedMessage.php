<?php

declare(strict_types=1);

namespace App\Data;

use ArkEcosystem\Crypto\Identities\Address;
use ArkEcosystem\Crypto\Identities\PublicKey;
use ArkEcosystem\Crypto\Utils\Message;
use BitWasp\Bitcoin\Bitcoin;
use BitWasp\Bitcoin\Crypto\EcAdapter\EcAdapterFactory;
use BitWasp\Bitcoin\Crypto\EcAdapter\Impl\PhpEcc\Signature\CompactSignature;
use BitWasp\Buffertools\Buffer;
use Exception;
use kornrunner\Keccak;

/**
 * A signature pasted by the user, either as the bare hex value or as the full
 * JSON that ARK Vault produces (`{"message", "signatory", "signature"}`).
 * The signature is an Ethereum style `personal_sign` signature (65 bytes of
 * `r`, `s` and `v` over the Keccak-256 hash of the prefixed message), so the
 * signer's address is recovered from it and compared to the expected address.
 * The recovered address is the proof of ownership, so Vault's `signatory` is
 * not needed.
 */
readonly class SignedMessage
{
    private const string SIGNATURE_PATTERN = '/^(?<r>[0-9a-f]{64})(?<s>[0-9a-f]{64})(?<v>[0-9a-f]{2})$/i';

    private function __construct(
        public string $signature,
        public ?string $message = null,
    ) {}

    public static function fromInput(string $input): self
    {
        $input = trim($input);

        /** @var mixed $decoded */
        $decoded = json_decode($input, true);

        if (! is_array($decoded)) {
            return new self($input);
        }

        return new self(
            signature: is_string($decoded['signature'] ?? null) ? $decoded['signature'] : '',
            message: is_string($decoded['message'] ?? null) ? $decoded['message'] : null,
        );
    }

    /**
     * Determine whether the owner of the address signed the message.
     * A message embedded in Vault's JSON must match the expected message.
     */
    public function verify(string $message, string $address): bool
    {
        if ($this->message !== null && $this->message !== $message) {
            return false;
        }

        $signerAddress = $this->recoverAddress($message);

        return $signerAddress !== null && strcasecmp($signerAddress, $address) === 0;
    }

    private function recoverAddress(string $message): ?string
    {
        if (preg_match(self::SIGNATURE_PATTERN, $this->withoutHexPrefix($this->signature), $parts) !== 1) {
            return null;
        }

        $v = (int) hexdec($parts['v']);
        $recoveryId = $v >= 27 ? $v - 27 : $v;

        if ($recoveryId < 0 || $recoveryId > 1) {
            return null;
        }

        try {
            $signature = new CompactSignature(
                adapter: EcAdapterFactory::getPhpEcc(Bitcoin::getMath(), Bitcoin::getGenerator()),
                r: gmp_init($parts['r'], 16),
                s: gmp_init($parts['s'], 16),
                recid: $recoveryId,
                compressed: true,
            );

            $hash = Buffer::hex(Keccak::hash(Message::MESSAGE_PREFIX.strlen($message).$message, 256));

            return Address::fromPublicKey(PublicKey::recover($hash, $signature)->publicKey);
        } catch (Exception) {
            return null;
        }
    }

    private function withoutHexPrefix(string $value): string
    {
        return str_starts_with(strtolower($value), '0x') ? substr($value, 2) : $value;
    }
}
