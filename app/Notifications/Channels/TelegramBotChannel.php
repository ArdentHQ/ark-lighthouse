<?php

declare(strict_types=1);

namespace App\Notifications\Channels;

use App\Enums\ChatApp;
use App\Notifications\Messages\ChatMessage;
use Illuminate\Http\Client\Response;

class TelegramBotChannel extends ChatWebhookChannel
{
    public static function apiUrl(string $method): ?string
    {
        $token = config('services.telegram.bot_token');

        return is_string($token) && $token !== '' ? "https://api.telegram.org/bot{$token}/{$method}" : null;
    }

    protected function app(): ChatApp
    {
        return ChatApp::Telegram;
    }

    /**
     * @param  array<string, string>  $destination
     */
    protected function endpoint(array $destination): ?string
    {
        return isset($destination['chat_id']) ? self::apiUrl('sendMessage') : null;
    }

    /**
     * Telegram answers 403 once the user blocked the bot or removed it from
     * the group.
     */
    protected function isGone(Response $response): bool
    {
        return $response->forbidden();
    }

    /**
     * @param  array<string, string>  $destination
     * @return array{chat_id: string, text: string, parse_mode: string, link_preview_options: array{is_disabled: bool}}
     */
    protected function payload(ChatMessage $message, array $destination): array
    {
        return [
            'chat_id' => $destination['chat_id'],
            'text' => '<b>'.$this->escape($message->title).'</b>'."\n".$this->escape($message->body),
            'parse_mode' => 'HTML',
            'link_preview_options' => ['is_disabled' => true],
        ];
    }

    /**
     * Telegram reads `&`, `<` and `>` as HTML.
     */
    private function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_NOQUOTES);
    }
}
