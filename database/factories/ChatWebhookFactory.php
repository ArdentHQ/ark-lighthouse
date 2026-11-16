<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ChatApp;
use App\Models\ChatWebhook;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChatWebhook>
 */
class ChatWebhookFactory extends Factory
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
            'app' => ChatApp::Slack,
            'enabled' => true,
            'destination' => ['url' => 'https://hooks.slack.com/services/T000/B000/XXXX'],
        ];
    }

    /**
     * Indicate that the webhook posts to Discord.
     */
    public function discord(): static
    {
        return $this->state(fn (array $attributes) => [
            'app' => ChatApp::Discord,
            'destination' => ['url' => 'https://discord.com/api/webhooks/123456/abc-DEF_789'],
        ]);
    }

    /**
     * Indicate that the Lighthouse bot posts to the user's Telegram chat.
     */
    public function telegram(): static
    {
        return $this->state(fn (array $attributes) => [
            'app' => ChatApp::Telegram,
            'destination' => ['chat_id' => '-1001234567890', 'chat_title' => 'Validator ops'],
        ]);
    }

    /**
     * Indicate that the user turned the webhook off.
     */
    public function disabled(): static
    {
        return $this->state(fn (array $attributes) => [
            'enabled' => false,
        ]);
    }
}
