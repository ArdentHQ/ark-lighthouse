<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use App\Networks\Address\CoreAddress;
use App\Networks\Address\DelegateAddress;
use App\Networks\Crypto\CoreSigner;
use App\Networks\Crypto\MessageSigner;
use App\Networks\Network;

final class FakeNetwork implements Network
{
    public function delegateTermSingular(): string
    {
        return 'delegate';
    }

    public function delegateTermPlural(): string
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

    public function address(): DelegateAddress
    {
        return new CoreAddress;
    }
}
