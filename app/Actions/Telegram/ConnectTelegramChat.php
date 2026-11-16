<?php

declare(strict_types=1);

namespace App\Actions\Telegram;

use App\Enums\ChatApp;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Link a Telegram chat to a user through a one-time code. The code travels
 * in the bot's start link, so it comes back from whichever chat the user
 * opened the link in, and only that user could have created it.
 */
class ConnectTelegramChat
{
    private const int CODE_MINUTES = 15;

    /**
     * Create a code the user hands to the bot from the chat to connect.
     */
    public function code(User $user): string
    {
        $code = Str::random(32);

        Cache::put(self::cacheKey($code), $user->id, now()->addMinutes(self::CODE_MINUTES));

        return $code;
    }

    /**
     * Connect the chat to the user the code belongs to and turn it on, or
     * return null when the code is unknown, expired or already used.
     *
     * @param  array{chat_id: string, chat_title: string}  $destination
     */
    public function connect(string $code, array $destination): ?User
    {
        $userId = Cache::pull(self::cacheKey($code));
        $user = is_int($userId) ? User::query()->find($userId) : null;

        $user?->chatWebhooks()->updateOrCreate(['app' => ChatApp::Telegram], [
            'enabled' => true,
            'destination' => $destination,
        ]);

        return $user;
    }

    private static function cacheKey(string $code): string
    {
        return "telegram-connect:{$code}";
    }
}
