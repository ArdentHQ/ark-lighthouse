<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Telegram\ConnectTelegramChat;
use App\Http\Requests\TelegramWebhookRequest;
use App\Notifications\Channels\TelegramBotChannel;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;

class TelegramWebhookController extends Controller
{
    /**
     * Connect the chat a user opened the bot's start link in, and answer in
     * that chat. A failed answer is only reported, since the code is spent
     * and a resent update could no longer connect the chat.
     */
    public function __invoke(TelegramWebhookRequest $request, ConnectTelegramChat $connectTelegramChat): Response
    {
        $code = $request->startCode();

        if ($code === null) {
            return response()->noContent();
        }

        $chatId = $request->chatId();
        $user = $code === '' ? null : $connectTelegramChat->connect($code, ['chat_id' => $chatId, 'chat_title' => $request->chatTitle()]);
        $name = config('app.name');

        $text = match (true) {
            $user !== null => __('Connected. :name will post your notifications here.', ['name' => $name]),
            $code === '' => __('To get notifications here, open your settings on :name and connect Telegram.', ['name' => $name]),
            default => __('This link has expired or was already used. Open your settings on :name and connect Telegram again.', ['name' => $name]),
        };

        rescue(fn () => $this->reply($chatId, $text));

        return response()->noContent();
    }

    private function reply(string $chatId, string $text): void
    {
        try {
            Http::timeout(10)
                ->post((string) TelegramBotChannel::apiUrl('sendMessage'), ['chat_id' => $chatId, 'text' => $text])
                ->throw();
        } catch (ConnectionException) {
            throw new ConnectionException('Could not reach Telegram.');
        }
    }
}
