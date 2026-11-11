<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use App\Networks\Network;

enum TestDelegate: string
{
    case Alpha = 'alpha';
    case Bravo = 'bravo';
    case Charlie = 'charlie';
    case Delta = 'delta';
    case Echo = 'echo';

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
     * @return array{username: string|null, address: string, public_key: string}
     */
    public function attributes(bool $withUsername = true): array
    {
        return [
            'username' => $withUsername ? $this->username() : null,
            'address' => $this->address(),
            'public_key' => $this->publicKey(),
        ];
    }

    public function address(): string
    {
        return app(Network::class)->address()->fromPublicKey($this->publicKey());
    }
}
