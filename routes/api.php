<?php

use App\Http\Controllers\Api\MtWebhookController;
use Illuminate\Support\Facades\Route;

Route::post('/webhook/mt', [MtWebhookController::class, 'receive'])
    ->middleware('throttle:120,1')
    ->name('api.webhook.mt');