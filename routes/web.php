<?php

use App\Http\Controllers\DelegateClaimController;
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
    });

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
