<?php

declare(strict_types=1);

namespace App\Networks\Address;

use ArkEcosystem\Crypto\Identities\Address;
use ArkEcosystem\Crypto\Networks\Mainnet;
use ArkEcosystem\Crypto\Networks\Testnet;
use Random\Randomizer;

/**
 * Mainsail addresses: hex strings that start with 0x.
 */
final class MainsailAddress implements DelegateAddress
{
    private const string PATTERN = '/^0x[0-9a-fA-F]{40}$/';

    private const string HEX_ALPHABET = '0123456789abcdef';

    /**
     * Mainsail derives one address per public key, so the webhook's chain makes
     * no difference to the result.
     */
    public function fromPublicKey(string $publicKey, ?int $webhookNetwork = null): string
    {
        return Address::fromPublicKey($publicKey);
    }

    public function matches(string $address): bool
    {
        return preg_match(self::PATTERN, $address) === 1;
    }

    public function randomAddress(): string
    {
        return '0x'.new Randomizer()->getBytesFromString(self::HEX_ALPHABET, 40);
    }

    /**
     * @return list<int>
     */
    public function webhookNetworks(): array
    {
        return [(new Mainnet)->chainId(), (new Testnet)->chainId()];
    }
}
