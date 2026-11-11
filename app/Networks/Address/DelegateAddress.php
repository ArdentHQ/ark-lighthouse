<?php

declare(strict_types=1);

namespace App\Networks\Address;

/**
 * The address format a network gives its delegates.
 */
interface DelegateAddress
{
    /**
     * Derive the address for a public key.
     *
     * @param  int|null  $webhookNetwork  the `data.network` of a webhook, or null for the network's default
     */
    public function fromPublicKey(string $publicKey, ?int $webhookNetwork = null): string;

    /**
     * Whether the value is an address on the network's default chain.
     */
    public function matches(string $address): bool;

    /**
     * A random value shaped like an address on the network's default chain.
     */
    public function randomAddress(): string;

    /**
     * The `data.network` values this network accepts webhooks for.
     *
     * @return list<int>
     */
    public function webhookNetworks(): array;
}
