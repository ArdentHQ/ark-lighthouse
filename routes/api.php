<?php

use App\Http\Controllers\TelegramWebhookController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

Route::post('webhooks', WebhookController::class)->name('webhooks');

Route::post('telegram/webhook', TelegramWebhookController::class)->name('telegram.webhook');
