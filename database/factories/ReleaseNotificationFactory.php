<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Delegate;
use App\Models\Release;
use App\Models\ReleaseNotification;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReleaseNotification>
 */
class ReleaseNotificationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'delegate_id' => Delegate::factory(),
            'release_id' => Release::factory()->published(),
        ];
    }

    /**
     * Make the recipient an owner of the delegate, as it is when the email is sent.
     */
    public function configure(): static
    {
        return $this->afterCreating(fn (ReleaseNotification $notification) => $notification->delegate->users()->syncWithoutDetaching([$notification->user_id]));
    }
}
