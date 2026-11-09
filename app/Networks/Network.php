<?php

declare(strict_types=1);

namespace App\Networks;

use App\Networks\Crypto\MessageSigner;

/**
 * The behaviour that differs between the networks this application can run on.
 *
 * A deployment binds one implementation, so the rest of the application never
 * names a node software or a crypto package.
 */
interface Network
{
    /**
     * The word this network displays for a single delegate.
     */
    public function delegateTerm(): string;

    /**
     * The word this network displays for several delegates.
     */
    public function delegateTerms(): string;

    /**
     * The name of the node software this network runs.
     */
    public function nodeSoftwareName(): string;

    /**
     * The one-time message a delegate owner signs to prove their address.
     */
    public function claimMessage(string $address, int $issuedAt): string;

    /**
     * The signer this network's wallets use.
     */
    public function signer(): MessageSigner;

    /**
     * Derive the address for a public key.
     *
     * @param  int|null  $webhookNetwork  the `data.network` of a webhook, or null for the network's default
     */
    public function addressFromPublicKey(string $publicKey, ?int $webhookNetwork = null): string;

    /**
     * The pattern an address on the network's default chain matches, as a delimited regex.
     */
    public function addressPattern(): string;

    /**
     * The `data.network` values this network accepts webhooks for.
     *
     * @return list<int>
     */
    public function webhookNetworks(): array;
}
