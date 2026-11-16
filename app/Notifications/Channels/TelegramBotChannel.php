<?php

declare(strict_types=1);

namespace App\Notifications\Channels;

use App\Enums\ChatApp;
use App\Notifications\Messages\ChatMessage;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class TelegramBotChannel extends ChatWebhookChannel
{
    public static function apiUrl(string $method): ?string
    {
        $token = config('services.telegram.bot_token');

        return is_string($token) && $token !== '' ? "https://api.telegram.org/bot{$token}/{$method}" : null;
    }

    /**
     * A connection error names the URL, which holds the bot token, so it is
     * replaced before it can reach a log.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ConnectionException
     * @throws RequestException
     */
    public static function post(string $method, array $data): void
    {
        $url = self::apiUrl($method) ?? throw new RuntimeException('The Telegram bot is not set up.');

        try {
            Http::timeout(10)->post($url, $data)->throw();
        } catch (ConnectionException) {
            throw new ConnectionException('Could not reach Telegram.');
        }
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
     * The bot answers 404 for a bad bot token, which is ours to fix, so only
     * a blocked bot counts as gone.
     *
     * @return list<int>
     */
    protected function goneStatuses(): array
    {
        return [403];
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
