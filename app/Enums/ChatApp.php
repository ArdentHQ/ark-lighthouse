<?php

declare(strict_types=1);

namespace App\Enums;

use App\Notifications\Channels\DiscordWebhookChannel;
use App\Notifications\Channels\SlackWebhookChannel;
use App\Notifications\Channels\TelegramBotChannel;

enum ChatApp: string
{
    case Slack = 'slack';
    case Discord = 'discord';
    case Telegram = 'telegram';

    public function label(): string
    {
        return match ($this) {
            self::Slack => 'Slack',
            self::Discord => 'Discord',
            self::Telegram => 'Telegram',
        };
    }

    /**
     * @return class-string<SlackWebhookChannel|DiscordWebhookChannel|TelegramBotChannel>
     */
    public function channel(): string
    {
        return match ($this) {
            self::Slack => SlackWebhookChannel::class,
            self::Discord => DiscordWebhookChannel::class,
            self::Telegram => TelegramBotChannel::class,
        };
    }

    /**
     * Whether the user connects a chat to the Lighthouse bot from Telegram
     * instead of entering a webhook URL.
     */
    public function connectsThroughBot(): bool
    {
        return $this === self::Telegram;
    }

    /**
     * Whether the deployment is set up to offer the app.
     */
    public function isAvailable(): bool
    {
        return match ($this) {
            self::Slack, self::Discord => true,
            self::Telegram => filled(config('services.telegram.bot_token')) && filled(config('services.telegram.bot_username')),
        };
    }

    /**
     * The fields the app's destination is made of, without presence rules.
     * Only the app's own webhook hosts are accepted, so the server never
     * posts to an address the user picked freely.
     *
     * @return array<string, list<string>>
     */
    public function destinationRules(): array
    {
        return match ($this) {
            self::Slack => [
                'url' => ['string', 'max:2048', 'regex:#^https://hooks\.slack\.com/services/[A-Za-z0-9_/-]+$#'],
            ],
            self::Discord => [
                'url' => ['string', 'max:2048', 'regex:#^https://(?:(?:ptb|canary)\.)?discord(?:app)?\.com/api/(?:v\d+/)?webhooks/\d+/[A-Za-z0-9_-]+$#'],
            ],
            self::Telegram => [],
        };
    }

    /**
     * The request rules for a `destination` made of the app's fields.
     *
     * @return array<string, list<string>>
     */
    public function destinationRequestRules(): array
    {
        $fields = $this->destinationRules();
        $rules = ['destination' => ['required', 'array:'.implode(',', array_keys($fields))]];

        foreach ($fields as $field => $fieldRules) {
            $rules["destination.{$field}"] = ['required', ...$fieldRules];
        }

        return $rules;
    }
}
