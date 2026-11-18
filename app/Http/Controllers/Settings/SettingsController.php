<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Middleware\RequireTwoFactorConfirmation;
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
            'notificationPreferences' => $user->only(User::NOTIFICATION_PREFERENCES),
            'twoFactorEnabled' => $user->hasEnabledTwoFactorAuthentication(),
            'isTwoFactorConfirmed' => RequireTwoFactorConfirmation::isConfirmed($request),
        ]);
    }
}
