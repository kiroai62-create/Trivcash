<?php

use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

// Provider webhooks: no session, no CSRF, signature verified on the raw body.
Route::post('/razorpay', [WebhookController::class, 'razorpay'])->name('webhooks.razorpay');
