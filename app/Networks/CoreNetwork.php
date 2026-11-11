<?php

declare(strict_types=1);

namespace App\Networks;

use App\Networks\Address\CoreAddress;
use App\Networks\Address\DelegateAddress;
use App\Networks\Crypto\CoreSigner;
use App\Networks\Crypto\MessageSigner;

/**
 * The ARK Core behaviour this deployment runs on: delegates on mainnet and
 * devnet, signing with Schnorr or DER encoded ECDSA.
 */
final class CoreNetwork implements Network
{
    public function delegateTerm(): string
    {
        return $this->profileValue('delegate_term');
    }

    public function delegatePluralTerm(): string
    {
        return $this->profileValue('delegate_plural_term');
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
        return new CoreSigner;
    }

    public function address(): DelegateAddress
    {
        return new CoreAddress;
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
