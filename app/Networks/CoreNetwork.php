<?php

declare(strict_types=1);

namespace App\Networks;

use ArkEcosystem\Crypto\Identities\Address;
use ArkEcosystem\Crypto\Identities\PublicKey;
use ArkEcosystem\Crypto\Networks\AbstractNetwork;
use ArkEcosystem\Crypto\Networks\Devnet;
use ArkEcosystem\Crypto\Networks\Mainnet;
use ArkEcosystem\Crypto\Utils\Hash;
use ArkEcosystem\Crypto\Utils\Message;
use InvalidArgumentException;

/**
 * The ARK Core behaviour this deployment runs on: delegates on mainnet and
 * devnet, signing with Schnorr or DER encoded ECDSA.
 */
final class CoreNetwork implements Network
{
    public function validatorTerm(): string
    {
        return 'delegate';
    }

    public function validatorTerms(): string
    {
        return 'delegates';
    }

    public function nodeSoftwareName(): string
    {
        return 'Core';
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

    public function verifySignature(string $message, string $publicKey, string $signature): bool
    {
        try {
            return PublicKey::fromHex($publicKey)->verifySchnorrOrECDSA(Hash::sha256($message), $signature);
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    public function addressFromPublicKey(string $publicKey, ?int $webhookNetwork = null): string
    {
        return Address::fromPublicKey($publicKey, $this->webhookNetwork($webhookNetwork));
    }

    public function addressPattern(): string
    {
        return '/^A[1-9A-HJ-NP-Za-km-z]{33}$/';
    }

    /**
     * @return array{publicKey: string, signature: string}
     */
    public function signMessage(string $message, string $passphrase): array
    {
        $signed = Message::sign($message, $passphrase);

        return ['publicKey' => $signed->publicKey, 'signature' => $signed->signature];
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
