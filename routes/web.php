<?php

use App\Enums\UserPermission;
use App\Http\Controllers\Admin\DelegateController as AdminDelegateController;
use App\Http\Controllers\Admin\DelegateReleaseEmailController as AdminDelegateReleaseEmailController;
use App\Http\Controllers\Admin\GitHubReleaseController as AdminGitHubReleaseController;
use App\Http\Controllers\Admin\MilestoneSyncController as AdminMilestoneSyncController;
use App\Http\Controllers\Admin\OverviewController as AdminOverviewController;
use App\Http\Controllers\Admin\ReleaseController as AdminReleaseController;
use App\Http\Controllers\Admin\ReleaseDelegateViewController as AdminReleaseDelegateViewController;
use App\Http\Controllers\Admin\ReleaseDeleteController as AdminReleaseDeleteController;
use App\Http\Controllers\Admin\ReleaseDraftController as AdminReleaseDraftController;
use App\Http\Controllers\Admin\ReleasePreviewController as AdminReleasePreviewController;
use App\Http\Controllers\Admin\ReleasePublishController as AdminReleasePublishController;
use App\Http\Controllers\Admin\ReleaseReminderController as AdminReleaseReminderController;
use App\Http\Controllers\Admin\ReleaseUnpublishController as AdminReleaseUnpublishController;
use App\Http\Controllers\CenterNotificationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DelegateClaimController;
use App\Http\Controllers\DelegateController;
use App\Http\Controllers\DismissUnclaimedDelegatesNoticeController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LegalPageController;
use App\Http\Controllers\ReleaseUpgradeController;
use App\Http\Middleware\EnsureDelegateIsClaimable;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::redirect('register', '/');

Route::controller(LegalPageController::class)->group(function () {
    Route::get('terms', 'terms')->name('terms');
    Route::get('privacy', 'privacy')->name('privacy');
});

Route::controller(DelegateClaimController::class)
    ->prefix('delegates/{delegate:address}/claim')
    ->name('delegates.claim.')
    ->group(function () {
        Route::middleware(EnsureDelegateIsClaimable::class)->group(function () {
            Route::get('/', 'show')->name('show');
            Route::post('challenge', 'regenerate')->middleware('throttle:10,1')->name('challenge');
            Route::post('verify', 'verify')->middleware('throttle:10,1')->name('verify');
            Route::post('account', 'storeAccount')->middleware(['guest', 'throttle:10,1'])->name('account');
        });
        Route::delete('/', 'destroy')->middleware('auth')->name('destroy');
        Route::put('email', 'updateEmail')->middleware(['auth', 'throttle:6,1'])->name('email');
        Route::post('verification', 'resendVerification')->middleware(['auth', 'throttle:6,1'])->name('verification');
    });

Route::middleware('auth')->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::post('releases/{release}/upgrades', [ReleaseUpgradeController::class, 'store'])->name('releases.upgrades.store');
    Route::delete('releases/{release}/upgrades', [ReleaseUpgradeController::class, 'destroy'])->name('releases.upgrades.destroy');
    Route::controller(CenterNotificationController::class)
        ->prefix('notifications')
        ->name('notifications.')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('read', 'markAllAsRead')->name('read-all');
            Route::post('{notification}/read', 'markAsRead')->name('read');
            Route::delete('/', 'destroyAll')->name('destroy-all');
            Route::delete('{notification}', 'destroy')->name('destroy');
        });
});

Route::get('delegates', DelegateController::class)
    ->middleware(['auth', 'verified'])
    ->name('delegates.index');

Route::delete('unclaimed-delegates-notice', DismissUnclaimedDelegatesNoticeController::class)
    ->middleware('auth')
    ->name('unclaimed-delegates-notice.destroy');

Route::middleware(['auth', 'verified', 'can:'.UserPermission::AccessAdmin->value])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', AdminOverviewController::class)->name('overview');
        Route::get('delegates', AdminDelegateController::class)->name('delegates');
        Route::post('delegates/{delegate:address}/release-email', AdminDelegateReleaseEmailController::class)->middleware('throttle:6,1')->name('delegates.release-email');
        Route::post('milestones/sync', AdminMilestoneSyncController::class)->middleware('throttle:6,1')->name('milestones.sync');
        Route::get('releases', [AdminReleaseController::class, 'index'])->name('releases');
        Route::post('releases', [AdminReleaseController::class, 'store'])->name('releases.store');
        Route::put('releases/{release}', [AdminReleaseController::class, 'update'])->name('releases.update');
        Route::get('releases/github-release', AdminGitHubReleaseController::class)->name('releases.github-release');
        Route::post('releases/preview', AdminReleasePreviewController::class)->name('releases.preview');
        Route::post('releases/drafts', [AdminReleaseDraftController::class, 'store'])->name('releases.drafts.store');
        Route::put('releases/{release}/draft', [AdminReleaseDraftController::class, 'update'])->name('releases.drafts.update');
        Route::get('releases/{release}/delegate-view', AdminReleaseDelegateViewController::class)->name('releases.delegate-view');
        Route::post('releases/{release}/publish', AdminReleasePublishController::class)->name('releases.publish');
        Route::get('releases/{release}/reminders', [AdminReleaseReminderController::class, 'index'])->name('releases.reminders.index');
        Route::post('releases/{release}/reminders', [AdminReleaseReminderController::class, 'store'])->middleware('throttle:6,1')->name('releases.reminders.store');
        Route::post('releases/{release}/unpublish', AdminReleaseUnpublishController::class)->name('releases.unpublish');
        Route::delete('releases/{release}', AdminReleaseDeleteController::class)->name('releases.destroy');
    });

require __DIR__.'/settings.php';
