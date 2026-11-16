<?php

declare(strict_types=1);

namespace App\Notifications\Channels;

use App\Enums\ChatApp;
use App\Notifications\Messages\ChatMessage;

class SlackWebhookChannel extends ChatWebhookChannel
{
    protected function app(): ChatApp
    {
        return ChatApp::Slack;
    }

    /**
     * Plain text blocks keep names like `nova_node` from being read as formatting.
     *
     * @param  array<string, string>  $destination
     * @return array{text: string, blocks: list<array<string, mixed>>}
     */
    protected function payload(ChatMessage $message, array $destination): array
    {
        return [
            'text' => $this->escape($message->title.': '.$message->body),
            'blocks' => [
                [
                    'type' => 'header',
                    'text' => ['type' => 'plain_text', 'text' => $message->title],
                ],
                [
                    'type' => 'section',
                    'text' => ['type' => 'plain_text', 'text' => $message->body],
                ],
            ],
        ];
    }

    /**
     * Slack reads `&`, `<` and `>` in `text` as control characters.
     */
    private function escape(string $text): string
    {
        return str_replace(['&', '<', '>'], ['&amp;', '&lt;', '&gt;'], $text);
    }
}
