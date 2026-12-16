<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Delegate;
use App\Models\Release;
use App\Models\ReleaseNotification;
use App\Models\User;
use App\Networks\Network;
use Illuminate\Database\Eloquent\Factories\Factory;
use LogicException;

/**
 * @extends Factory<Delegate>
 */
class DelegateFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'username' => fake()->unique()->userName(),
            'address' => app(Network::class)->address()->randomAddress(),
            'public_key' => strtolower(fake()->unique()->regexify(app(Network::class)->signer()->publicKeyPattern())),
            'rank' => fake()->unique()->numberBetween(1, 2000),
            'is_resigned' => false,
        ];
    }

    /**
     * Indicate that the delegate has been claimed by an account.
     */
    public function claimed(?User $user = null): static
    {
        return $this->hasAttached($user ?? User::factory(), relationship: 'users');
    }

    /**
     * Indicate that the delegate's owner has been emailed about the release,
     * or about the latest published one when none is given.
     */
    public function notified(?Release $release = null): static
    {
        return $this->afterCreating(fn (Delegate $delegate) => ReleaseNotification::factory()
            ->for($delegate)
            ->for($delegate->users()->first() ?? throw new LogicException('Only a claimed delegate can be notified.'))
            ->for($release ?? Release::latestPublished() ?? Release::factory()->published()->create())
            ->create());
    }

    /**
     * Indicate that the delegate was observed on-chain running the version.
     */
    public function observedOn(string $version): static
    {
        return $this->state(fn (array $attributes) => [
            'observed_ip' => fake()->ipv4(),
            'observed_version' => $version,
            'observed_at' => now(),
        ]);
    }

    /**
     * Indicate that the delegate registered without a username.
     */
    public function withoutUsername(): static
    {
        return $this->state(fn (array $attributes) => [
            'username' => null,
        ]);
    }

    /**
     * Indicate that the delegate has resigned.
     */
    public function resigned(): static
    {
        return $this->state(fn (array $attributes) => [
            'rank' => null,
            'is_resigned' => true,
        ]);
    }
}
