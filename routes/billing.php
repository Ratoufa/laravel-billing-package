<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Ratoufa\Billing\Http\Controllers\WebhookController;

Route::post(
    config('billing.webhooks.prefix', 'billing/webhook').'/{provider}',
    [WebhookController::class, 'handle']
)
    ->name('billing.webhook')
    ->middleware(config('billing.webhooks.middleware', ['api']));
