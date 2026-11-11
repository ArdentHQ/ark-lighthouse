<?php

declare(strict_types=1);

namespace App\Networks;

use App\Networks\Address\DelegateAddress;
use App\Networks\Address\MainsailAddress;
use App\Networks\Crypto\MainsailSigner;
use App\Networks\Crypto\MessageSigner;

/**
 * The Mainsail behaviour this deployment runs on: validators on mainnet and
 * testnet, signing with the Ethereum style personal_sign signature.
 */
final class MainsailNetwork implements Network
{
    public function delegateTermSingular(): string
    {
        return $this->profileValue('delegate_term_singular');
    }

    public function delegateTermPlural(): string
    {
        return $this->profileValue('delegate_term_plural');
    }

    public function nodeSoftwareName(): string
    {
        return $this->profileValue('software_name');
    }

    public function claimMessage(string $address, int $issuedAt): string
    {
        return sprintf(
            '%s:%s:%d',
            config()->string('services.ark.claim_message_prefix'),
            $address,
            $issuedAt,
        );
    }

    public function signer(): MessageSigner
    {
        return new MainsailSigner;
    }

    public function address(): DelegateAddress
    {
        return new MainsailAddress;
    }

    /**
     * A string value from the active network profile, unless the deployment
     * overrides it.
     */
    private function profileValue(string $key): string
    {
        $override = config('networks.overrides.'.$key);

        if (is_string($override) && $override !== '') {
            return $override;
        }

        return config()->string('networks.'.config()->string('networks.profile').'.'.$key);
    }
}
