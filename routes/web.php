<?php

use App\Enums\UserPermission;
use App\Http\Controllers\Admin\DelegateController as AdminDelegateController;
use App\Http\Controllers\Admin\OverviewController as AdminOverviewController;
use App\Http\Controllers\Admin\ReleaseController as AdminReleaseController;
use App\Http\Controllers\DelegateClaimController;
use App\Http\Controllers\DismissUnclaimedDelegateNoticeController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::controller(DelegateClaimController::class)
    ->prefix('delegates/{delegate:username}/claim')
    ->name('delegates.claim.')
    ->group(function () {
        Route::get('/', 'show')->name('show');
        Route::post('challenge', 'regenerate')->middleware('throttle:10,1')->name('challenge');
        Route::post('verify', 'verify')->middleware('throttle:10,1')->name('verify');
        Route::post('account', 'storeAccount')->middleware(['guest', 'throttle:10,1'])->name('account');
    });

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
});

Route::delete('unclaimed-delegate-notices/{notice}', DismissUnclaimedDelegateNoticeController::class)
    ->middleware('auth')
    ->name('unclaimed-delegate-notices.destroy');

Route::middleware(['auth', 'verified', 'can:'.UserPermission::AccessAdmin->value])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', AdminOverviewController::class)->name('overview');
        Route::get('delegates', AdminDelegateController::class)->name('delegates');
        Route::get('releases', AdminReleaseController::class)->name('releases');
    });

require __DIR__.'/settings.php';
