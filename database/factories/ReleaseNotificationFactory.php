<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Delegate;
use App\Models\Release;
use App\Models\ReleaseNotification;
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
            'delegate_id' => Delegate::factory(),
            'release_id' => Release::factory()->published(),
        ];
    }
}
