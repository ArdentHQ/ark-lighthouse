<?php

declare(strict_types=1);

namespace App\Networks;

use App\Networks\Crypto\CoreSigner;
use App\Networks\Crypto\MessageSigner;
use ArkEcosystem\Crypto\Identities\Address;
use ArkEcosystem\Crypto\Networks\AbstractNetwork;
use ArkEcosystem\Crypto\Networks\Devnet;
use ArkEcosystem\Crypto\Networks\Mainnet;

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

    public function delegateTerms(): string
    {
        return $this->profileValue('delegate_terms');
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

    public function addressFromPublicKey(string $publicKey, ?int $webhookNetwork = null): string
    {
        return Address::fromPublicKey($publicKey, $this->webhookNetwork($webhookNetwork));
    }

    public function addressPattern(): string
    {
        return $this->profileValue('address_pattern');
    }

    /**
     * @return list<int>
     */
    public function webhookNetworks(): array
    {
        return [(new Mainnet)->pubKeyHash(), (new Devnet)->pubKeyHash()];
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

    /**
     * The crypto network a webhook was sent on, mainnet when it names none.
     */
    private function webhookNetwork(?int $webhookNetwork): AbstractNetwork
    {
        return $webhookNetwork === (new Devnet)->pubKeyHash() ? new Devnet : new Mainnet;
    }
}
