<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Enums\ChatApp;
use App\Http\Controllers\Controller;
use App\Http\Middleware\RequireTwoFactorConfirmation;
use App\Models\ChatWebhook;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    /**
     * Show the notification preferences, account security and danger zone.
     */
    public function edit(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('settings/index', [
            'notificationsAvailable' => $user->canManageNotifications(),
            'notificationPreferences' => $user->only(User::NOTIFICATION_PREFERENCES),
            'notifyByEmail' => $user->notify_by_email,
            'twoFactorEnabled' => $user->hasEnabledTwoFactorAuthentication(),
            'chatWebhooks' => $this->chatWebhooks($user),
            'isTwoFactorConfirmed' => RequireTwoFactorConfirmation::isConfirmed($request),
        ]);
    }

    /**
     * @return array<string, array{enabled: bool, destination: array<string, string>|null}>
     */
    private function chatWebhooks(User $user): array
    {
        $webhooks = $user->chatWebhooks->keyBy(fn (ChatWebhook $webhook): string => $webhook->app->value);

        return collect(ChatApp::cases())
            ->filter(fn (ChatApp $app): bool => $app->isAvailable())
            ->mapWithKeys(fn (ChatApp $app): array => [$app->value => [
                'enabled' => $webhooks->get($app->value)->enabled ?? false,
                'destination' => $webhooks->get($app->value)?->destination,
            ]])
            ->all();
    }
}
