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

    public function connectsThroughBot(): bool
    {
        return $this === self::Telegram;
    }

    public function isAvailable(): bool
    {
        return match ($this) {
            self::Slack, self::Discord => true,
            self::Telegram => filled(config('services.telegram.bot_token')) && filled(config('services.telegram.bot_username')),
        };
    }

    /**
     * Only the app's own webhook hosts are accepted, so the server never
     * posts to an address the user picked freely. Empty for an app that
     * connects through the bot.
     *
     * @return array<string, list<string>>
     */
    public function webhookUrlRules(): array
    {
        return match ($this) {
            self::Slack => self::urlRules('#^https://hooks\.slack\.com/services/[A-Za-z0-9_/-]+$#'),
            self::Discord => self::urlRules('#^https://(?:(?:ptb|canary)\.)?discord(?:app)?\.com/api/(?:v\d+/)?webhooks/\d+/[A-Za-z0-9_-]+$#'),
            self::Telegram => [],
        };
    }

    /**
     * @return array<string, list<string>>
     */
    private static function urlRules(string $pattern): array
    {
        return [
            'destination' => ['required', 'array:url'],
            'destination.url' => ['required', 'string', 'max:2048', "regex:{$pattern}"],
        ];
    }
}
