<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Notifications\Channels\TelegramBotChannel;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('telegram:webhook')]
#[Description('Point the Telegram bot at this app, so it can connect the chats users open it in')]
class SetTelegramWebhookCommand extends Command
{
    public function handle(): int
    {
        $secret = config('services.telegram.webhook_secret');

        if (TelegramBotChannel::apiUrl('setWebhook') === null || ! is_string($secret) || $secret === '') {
            $this->components->error('Set TELEGRAM_BOT_TOKEN and TELEGRAM_WEBHOOK_SECRET first.');

            return self::FAILURE;
        }

        TelegramBotChannel::post('setWebhook', [
            'url' => route('telegram.webhook'),
            'secret_token' => $secret,
            'allowed_updates' => ['message'],
        ]);

        $this->components->info('The Telegram bot now sends its updates to '.route('telegram.webhook').'.');

        return self::SUCCESS;
    }
}
