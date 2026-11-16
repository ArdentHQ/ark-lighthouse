<?php

declare(strict_types=1);

namespace App\Notifications\Channels;

use App\Enums\ChatApp;
use App\Notifications\Messages\ChatMessage;

class DiscordWebhookChannel extends ChatWebhookChannel
{
    private const int EMBED_COLOR = 0x007DFF;

    protected function app(): ChatApp
    {
        return ChatApp::Discord;
    }

    /**
     * Mentions are turned off so a message can never ping the server.
     *
     * @param  array<string, string>  $destination
     * @return array{embeds: list<array{title: string, description: string, color: int}>, allowed_mentions: array{parse: list<string>}}
     */
    protected function payload(ChatMessage $message, array $destination): array
    {
        return [
            'embeds' => [
                [
                    'title' => $message->title,
                    'description' => $this->escape($message->body),
                    'color' => self::EMBED_COLOR,
                ],
            ],
            'allowed_mentions' => ['parse' => []],
        ];
    }

    /**
     * Keeps names like `nova_node` from being read as markdown.
     */
    private function escape(string $text): string
    {
        return (string) preg_replace('/([\\\\*_~`|])/', '\\\\$1', $text);
    }
}
