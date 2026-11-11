<?php

declare(strict_types=1);

namespace App\Networks\Address;

use ArkEcosystem\Crypto\Identities\Address;
use ArkEcosystem\Crypto\Networks\AbstractNetwork;
use ArkEcosystem\Crypto\Networks\Devnet;
use ArkEcosystem\Crypto\Networks\Mainnet;
use Random\Randomizer;

/**
 * ARK Core addresses: base58 strings that start with A on mainnet.
 */
final class CoreAddress implements DelegateAddress
{
    private const string PATTERN = '/^A[1-9A-HJ-NP-Za-km-z]{33}$/';

    private const string BASE58_ALPHABET = '123456789ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz';

    public function fromPublicKey(string $publicKey, ?int $webhookNetwork = null): string
    {
        return Address::fromPublicKey($publicKey, $this->webhookNetwork($webhookNetwork));
    }

    public function matches(string $address): bool
    {
        return preg_match(self::PATTERN, $address) === 1;
    }

    public function randomAddress(): string
    {
        return 'A'.new Randomizer()->getBytesFromString(self::BASE58_ALPHABET, 33);
    }

    /**
     * @return list<int>
     */
    public function webhookNetworks(): array
    {
        return [(new Mainnet)->pubKeyHash(), (new Devnet)->pubKeyHash()];
    }

    /**
     * The crypto network a webhook was sent on, mainnet when it names none.
     */
    private function webhookNetwork(?int $webhookNetwork): AbstractNetwork
    {
        return $webhookNetwork === (new Devnet)->pubKeyHash() ? new Devnet : new Mainnet;
    }
}
