<?php

use App\Http\Controllers\Settings\EmailController;
use App\Http\Controllers\Settings\NotificationController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use App\Http\Controllers\Settings\SettingsController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::get('settings', [SettingsController::class, 'edit'])->name('settings.edit');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::put('settings/email', [EmailController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('pending-email.update');

    Route::get('settings/email/verify/{id}/{hash}', [EmailController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('pending-email.verify');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->middleware(RequirePassword::class)
        ->name('security.edit');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::delete('settings/two-factor', [SecurityController::class, 'disableTwoFactor'])
        ->middleware('throttle:6,1')
        ->name('two-factor.disable-confirmed');

    Route::put('settings/notifications', [NotificationController::class, 'update'])->name('notifications.update');

    Route::inertia('settings/appearance', 'settings/appearance')->name('appearance.edit');
});

Route::get('.well-known/passkey-endpoints', function () {
    return response()->json([
        'enroll' => route('security.edit'),
        'manage' => route('security.edit'),
    ]);
})->name('well-known.passkeys');
