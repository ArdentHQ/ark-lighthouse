<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Delegate;
use App\Models\User;
use ArkEcosystem\Crypto\Identities\Address;
use ArkEcosystem\Crypto\Identities\PrivateKey;
use ArkEcosystem\Crypto\Networks\AbstractNetwork;
use ArkEcosystem\Crypto\Networks\Devnet;
use ArkEcosystem\Crypto\Networks\Mainnet;
use ArkEcosystem\Crypto\Networks\Testnet;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use UnexpectedValueException;

class DelegateSeeder extends Seeder
{
    private const int RANKED_COUNT = 60;

    private const int RESIGNED_COUNT = 5;

    private const string CLAIMING_USER_EMAIL = 'user@example.com';

    /**
     * Unranked delegates whose keys come from a known passphrase, so a claim
     * can be signed locally. Import the passphrase into ARK Vault, or print
     * the JSON to paste into the signature field with:
     * `php artisan tinker --execute 'echo ArkEcosystem\Crypto\Utils\Message::sign("<message>", "<passphrase>")->toJson();'`
     *
     * @var array<string, string>
     */
    public const array SIGNABLE_DELEGATES = [
        'signable_one' => 'lighthouse signable delegate one',
        'signable_two' => 'lighthouse signable delegate two',
        'signable_three' => 'lighthouse signable delegate three',
    ];

    /**
     * Seed fake delegates for local development without reaching the network,
     * then mock claims on the active set. Each step is
     * skipped once its data exists, so it never mixes with delegates loaded
     * by the SyncDelegates job or with real claims.
     */
    public function run(): void
    {
        if (! Delegate::query()->exists()) {
            $this->seedDelegates();
        }

        $this->seedSignableDelegates();

        if (! Delegate::query()->claimed()->exists()) {
            $this->seedClaims();
        }
    }

    /**
     * Seed ranked and resigned delegates and mark the top ranks as the active set.
     */
    private function seedDelegates(): void
    {
        foreach (range(1, self::RANKED_COUNT) as $rank) {
            Delegate::factory()->create(['rank' => $rank]);
        }

        Delegate::factory()->count(self::RESIGNED_COUNT)->resigned()->create();

        Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, config()->integer('services.ark.active_set_size'));
    }

    /**
     * Seed the delegates with known passphrases, skipping any that already exist.
     */
    private function seedSignableDelegates(): void
    {
        foreach (self::SIGNABLE_DELEGATES as $username => $passphrase) {
            Delegate::query()->firstOrCreate(['username' => $username], [
                'address' => Address::fromPassphrase($passphrase, $this->cryptoNetwork()),
                'public_key' => PrivateKey::fromPassphrase($passphrase)->getPublicKey()->getHex(),
                'rank' => null,
                'is_resigned' => false,
            ]);
        }
    }

    /**
     * The crypto package network this deployment derives delegate addresses on.
     */
    private function cryptoNetwork(): AbstractNetwork
    {
        return match (strtolower(config()->string('services.ark.crypto_network'))) {
            'mainnet' => Mainnet::new(),
            'testnet' => Testnet::new(),
            'devnet' => Devnet::new(),
            default => throw new UnexpectedValueException('The configured crypto network is not a known one.'),
        };
    }

    /**
     * Claim all but 1 in every 9 active delegates for the seeded regular
     * user. The unclaimed ones are spread out so the top ranks show a mix of
     * both.
     */
    private function seedClaims(): void
    {
        $user = User::query()->firstWhere('email', self::CLAIMING_USER_EMAIL)
            ?? User::factory()->create(['name' => 'Test User', 'email' => self::CLAIMING_USER_EMAIL]);

        $claimed = Delegate::query()
            ->active()
            ->orderBy('rank')
            ->get()
            ->filter(fn (Delegate $delegate, int $index): bool => $index % 9 !== 2)
            ->values();

        $user->delegates()->attach($claimed);
    }
}
