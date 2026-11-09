<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use App\Networks\Crypto\CoreSigner;
use App\Networks\Crypto\MessageSigner;
use App\Networks\Network;

final class FakeNetwork implements Network
{
    public function delegateTerm(): string
    {
        return 'delegate';
    }

    public function delegateTerms(): string
    {
        return 'delegates';
    }

    public function nodeSoftwareName(): string
    {
        return 'Fake';
    }

    public function claimMessage(string $address, int $issuedAt): string
    {
        return sprintf('fake:%s:%d', $address, $issuedAt);
    }

    public function signer(): MessageSigner
    {
        return new CoreSigner;
    }

    public function addressFromPublicKey(string $publicKey, ?int $webhookNetwork = null): string
    {
        return 'FAKE';
    }

    public function addressPattern(): string
    {
        return '/^FAKE$/';
    }

    /**
     * @return list<int>
     */
    public function webhookNetworks(): array
    {
        return [23];
    }
}
