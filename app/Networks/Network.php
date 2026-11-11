<?php

declare(strict_types=1);

namespace App\Networks;

use App\Networks\Address\DelegateAddress;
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
    public function delegateTermSingular(): string;

    /**
     * The word this network displays for several delegates.
     */
    public function delegateTermPlural(): string;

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
     * The address format this network gives its delegates.
     */
    public function address(): DelegateAddress;
}
