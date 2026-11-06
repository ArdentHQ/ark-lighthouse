<?php

declare(strict_types=1);

namespace Tests\Fixtures;

/**
 * Validators with real keys for tests that need known values. Each one is a
 * single wallet derived from its passphrase, so the public key is the same on
 * both networks and only the address format differs.
 */
enum TestValidator: string
{
    case Alpha = 'alpha';
    case Bravo = 'bravo';
    case Charlie = 'charlie';
    case Delta = 'delta';
    case Echo = 'echo';

    /**
     * Whether tests run against Mainsail rather than ARK Core, which decides
     * the address format address() returns.
     */
    public const bool IS_MAINSAIL = false;

    public function username(): string
    {
        return $this->value;
    }

    public function passphrase(): string
    {
        return 'lighthouse test validator '.$this->value;
    }

    public function publicKey(): string
    {
        return match ($this) {
            self::Alpha => '03258d07f729db8a61bd14a193d5ee71ed613948d67928684b3ddc4a623d308ed4',
            self::Bravo => '02e6695b8cabc9cb0ac22b7bce517d569d4efa0be8cd976f3fb3b08e9464ba1819',
            self::Charlie => '03b0160a09a12ff27d467d19b9c7489adfbfe11b665242913990e95e36196127ff',
            self::Delta => '0380747c2d0b693dd06d159a3c1a505d3c3e05d7073584e027514854e7b67ac6a7',
            self::Echo => '022b31363b8235276c1700133ddc2a16f44ecaf188a6134367d091e43f795b112b',
        };
    }

    /**
     * The validator's columns, to pass to the delegate factory.
     *
     * @return array{username: string, address: string, public_key: string}
     */
    public function attributes(): array
    {
        return [
            'username' => $this->username(),
            'address' => $this->address(),
            'public_key' => $this->publicKey(),
        ];
    }

    /**
     * The address on the network tests run against.
     */
    public function address(): string
    {
        return self::IS_MAINSAIL ? $this->mainsailAddress() : $this->arkAddress();
    }

    /**
     * The address on ARK Core, as the crypto library derives it for testnet.
     */
    public function arkAddress(): string
    {
        return match ($this) {
            self::Alpha => 'AQ1UFi7SHB5EJNUQqL8Fx5XETYdZRhLbsD',
            self::Bravo => 'AG3ogXX9iQ2XGBpEEJFcqq4ryrm5BsuwZ2',
            self::Charlie => 'ATSKPop9bTkLk7ovVXSJ4tzwPG2gh3PG6G',
            self::Delta => 'ARf4PhcTmQ447tm365URSnq5S5wamMsYsW',
            self::Echo => 'AbFc1U4FU3kEwHZwDLVxctwxTQRHSxsT22',
        };
    }

    /**
     * The checksummed address on Mainsail.
     */
    public function mainsailAddress(): string
    {
        return match ($this) {
            self::Alpha => '0x385Dd394FBe79EAd827b456EECfD180Fe41c2EBB',
            self::Bravo => '0xC331dcAc56C2e11fF493b8F1Ebc69fDCcc2524e1',
            self::Charlie => '0x55775eF042E9D5507dd4CbfAa6039752BBD0D619',
            self::Delta => '0x98b75A180d347ED5b77108b159E020CCF8730ae3',
            self::Echo => '0xA7ACf6289f411A55cEd7A578795ccEb19FB8Ee33',
        };
    }
}
