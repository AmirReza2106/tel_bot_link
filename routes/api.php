<?php

use App\Http\Controllers\TelegramController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TelegramWebhookController;

Route::post(
    '/telegram/webhook',
    [TelegramController::class, 'webhook']
)
    ->middleware([\App\Http\Middleware\VerifyTelegramWebhookMiddleware::class])
    ->name('telegram.webhook');
