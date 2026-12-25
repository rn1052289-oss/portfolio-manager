<?php

declare(strict_types=1);

use App\Http\Controllers\Api\Webhook\StripeWebhookController;
use Illuminate\Support\Facades\Route;

// 認証の代わりに、Controller内でStripeの署名を検証する。
Route::post('/webhooks/stripe', StripeWebhookController::class)
    ->name('api.webhooks.stripe');
