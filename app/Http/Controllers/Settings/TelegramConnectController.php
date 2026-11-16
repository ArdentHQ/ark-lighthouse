<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Actions\Telegram\ConnectTelegramChat;
use App\Enums\ChatApp;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TelegramConnectController extends Controller
{
    /**
     * Open the bot with a fresh code, either in a private chat or with
     * Telegram asking which group to add the bot to.
     */
    public function __invoke(Request $request, ConnectTelegramChat $connectTelegramChat, string $chatType): RedirectResponse
    {
        abort_unless(ChatApp::Telegram->isAvailable(), 404);

        /** @var User $user */
        $user = $request->user();

        return redirect()->away(sprintf(
            'https://t.me/%s?%s=%s',
            config()->string('services.telegram.bot_username'),
            $chatType === 'group' ? 'startgroup' : 'start',
            $connectTelegramChat->code($user),
        ));
    }
}
