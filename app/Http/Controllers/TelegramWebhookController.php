<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Telegram\ConnectTelegramChat;
use App\Enums\ChatApp;
use App\Http\Requests\TelegramWebhookRequest;
use App\Notifications\Channels\ChatWebhookChannel;
use App\Notifications\Channels\TelegramBotChannel;
use App\Notifications\ChatWebhookCheck;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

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

        $destination = ['chat_id' => $request->chatId(), 'chat_title' => $request->chatTitle()];
        $user = $code === '' ? null : $connectTelegramChat->connect($code, $destination);

        rescue(fn () => match (true) {
            $user !== null => Notification::route(ChatWebhookChannel::ROUTE, [ChatApp::Telegram->value => $destination])
                ->notifyNow(new ChatWebhookCheck(ChatApp::Telegram)),
            $code === '' => $this->reply($destination['chat_id'], __('To get notifications here, open your settings on :name and connect Telegram.', ['name' => config('app.name')])),
            default => $this->reply($destination['chat_id'], __('This link has expired or was already used. Open your settings on :name and connect Telegram again.', ['name' => config('app.name')])),
        });

        return response()->noContent();
    }

    private function reply(string $chatId, string $text): void
    {
        Http::timeout(10)
            ->post((string) TelegramBotChannel::apiUrl('sendMessage'), ['chat_id' => $chatId, 'text' => $text])
            ->throw();
    }
}
