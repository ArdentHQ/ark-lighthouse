<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class TelegramWebhookRequest extends FormRequest
{
    /**
     * Telegram sends back the secret the webhook was registered with.
     */
    public function authorize(): bool
    {
        $secret = config('services.telegram.webhook_secret');

        return is_string($secret) && $secret !== ''
            && hash_equals($secret, (string) $this->header('X-Telegram-Bot-Api-Secret-Token'));
    }

    /**
     * Updates the bot does not act on are accepted as they are, since
     * Telegram keeps resending any update it gets an error for.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * The code of a `/start <code>` message, which in a group reads
     * `/start@bot_name <code>`. An empty string for a bare `/start`, and
     * null for any other update.
     */
    public function startCode(): ?string
    {
        $text = $this->input('message.text');

        if (! is_string($text) || preg_match('#^/start(?:@\w+)?(?:\s+([A-Za-z0-9]{1,64}))?\s*$#', $text, $match) !== 1) {
            return null;
        }

        return $match[1] ?? '';
    }

    public function chatId(): string
    {
        return (string) $this->integer('message.chat.id');
    }

    /**
     * The group's title, or the user's name in a private chat.
     */
    public function chatTitle(): string
    {
        $title = $this->string('message.chat.title')->value();

        if ($title !== '') {
            return $title;
        }

        return trim($this->string('message.chat.first_name').' '.$this->string('message.chat.last_name'));
    }
}
