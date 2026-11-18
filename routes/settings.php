<?php

use App\Http\Controllers\Settings\EmailController;
use App\Http\Controllers\Settings\NotificationController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use App\Http\Controllers\Settings\SettingsController;
use App\Http\Middleware\RequireTwoFactorConfirmation;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::get('settings', [SettingsController::class, 'edit'])->name('settings.edit');

    Route::put('settings/email', [EmailController::class, 'update'])
        ->middleware(['throttle:6,1', RequireTwoFactorConfirmation::class])
        ->name('pending-email.update');

    Route::post('settings/two-factor/confirm', [SecurityController::class, 'confirmTwoFactor'])
        ->middleware('throttle:two-factor-code')
        ->name('two-factor.confirm-access');

    Route::get('settings/email/verify/{id}/{hash}', [EmailController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('pending-email.verify');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])
        ->middleware(RequireTwoFactorConfirmation::class)
        ->name('profile.destroy');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware(['throttle:6,1', RequireTwoFactorConfirmation::class])
        ->name('user-password.update');

    Route::delete('settings/two-factor', [SecurityController::class, 'disableTwoFactor'])
        ->middleware('throttle:two-factor-code')
        ->name('two-factor.disable-confirmed');

    Route::put('settings/notifications', [NotificationController::class, 'update'])->name('notifications.update');
});
