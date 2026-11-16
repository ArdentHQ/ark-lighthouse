<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Notifications\Channels\TelegramBotChannel;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

#[Signature('telegram:webhook')]
#[Description('Point the Telegram bot at this app, so it can connect the chats users open it in')]
class SetTelegramWebhookCommand extends Command
{
    /**
     * Register the webhook with the secret Telegram sends back on every
     * update. Only messages are needed, since chats connect with `/start`.
     */
    public function handle(): int
    {
        $endpoint = TelegramBotChannel::apiUrl('setWebhook');
        $secret = config('services.telegram.webhook_secret');

        if ($endpoint === null || ! is_string($secret) || $secret === '') {
            $this->components->error('Set TELEGRAM_BOT_TOKEN and TELEGRAM_WEBHOOK_SECRET first.');

            return self::FAILURE;
        }

        Http::timeout(10)->post($endpoint, [
            'url' => route('telegram.webhook'),
            'secret_token' => $secret,
            'allowed_updates' => ['message'],
        ])->throw();

        $this->components->info('The Telegram bot now sends its updates to '.route('telegram.webhook').'.');

        return self::SUCCESS;
    }
}
