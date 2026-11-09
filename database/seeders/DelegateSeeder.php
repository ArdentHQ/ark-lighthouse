<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Delegate;
use App\Models\User;
use App\Networks\Network;
use Database\Factories\DelegateFactory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

class DelegateSeeder extends Seeder
{
    private const int RANKED_COUNT = 60;

    private const int RESIGNED_COUNT = 5;

    /**
     * Every nth ranked delegate is seeded without a username, as delegates
     * may register without one.
     */
    private const int UNNAMED_EVERY = 10;

    private const string CLAIMING_USER_EMAIL = 'user@example.com';

    /**
     * Unranked delegates whose keys come from a known passphrase, so a claim
     * can be signed locally. Import the passphrase into the network's wallet,
     * or print the signature to paste into the field with:
     * `php artisan tinker --execute 'echo app(App\Networks\Network::class)->signer()->sign("<message>", "<passphrase>")["signature"];'`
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
            Delegate::factory()
                ->when($rank % self::UNNAMED_EVERY === 0, fn (DelegateFactory $factory) => $factory->withoutUsername())
                ->create(['rank' => $rank]);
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
            // Both networks derive the public key while signing the message.
            $publicKey = app(Network::class)->signer()->sign($username, $passphrase)['publicKey'];

            Delegate::query()->firstOrCreate(['username' => $username], [
                'address' => app(Network::class)->address()->fromPublicKey($publicKey),
                'public_key' => $publicKey,
                'rank' => null,
                'is_resigned' => false,
            ]);
        }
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
