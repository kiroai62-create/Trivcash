<?php

use App\Http\Controllers\Api\V1;
use Illuminate\Support\Facades\Route;

/*
| /api/v1 (prefix set in bootstrap/app.php). JSON only. Bearer tokens (Sanctum).
| Response envelope: { "data": ..., "meta": ... } or { "message", "code", "errors"? }.
*/

Route::get('/status', [V1\MetaController::class, 'status'])->name('api.status');

Route::prefix('auth')->group(function () {
    Route::post('/register', [V1\AuthController::class, 'register'])->middleware('throttle:register');
    Route::post('/login', [V1\AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('/forgot-password', [V1\AuthController::class, 'forgotPassword'])->middleware('throttle:password-reset');
});

Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    Route::get('/auth/me', [V1\AuthController::class, 'me']);
    Route::post('/auth/logout', [V1\AuthController::class, 'logout']);
    Route::post('/auth/logout-all', [V1\AuthController::class, 'logoutAll']);
    Route::post('/auth/email/resend', [V1\AuthController::class, 'resendVerification'])->middleware('throttle:verification');

    // Catalogue (read-only, published data only)
    Route::middleware('throttle:search')->group(function () {
        Route::get('/catalogue/meta', [V1\CatalogueController::class, 'meta']);
        Route::get('/card-products', [V1\CatalogueController::class, 'products']);
        Route::get('/card-products/{cardProduct:id}', [V1\CatalogueController::class, 'product']);
        Route::get('/programmes', [V1\CatalogueController::class, 'programmes']);
        Route::get('/transfer-rules', [V1\CatalogueController::class, 'transfers']);
        Route::get('/offers', [V1\CatalogueController::class, 'offers']);
        Route::get('/offers/{offer}', [V1\CatalogueController::class, 'offer']);
    });

    Route::middleware('verified')->group(function () {
        Route::get('/profile', [V1\ProfileController::class, 'show']);
        Route::patch('/profile', [V1\ProfileController::class, 'update']);
        Route::put('/profile/password', [V1\ProfileController::class, 'password'])->middleware('throttle:login');
        Route::get('/profile/sessions', [V1\ProfileController::class, 'sessions']);
        Route::delete('/profile/sessions/{tokenId}', [V1\ProfileController::class, 'revoke']);
        Route::put('/profile/notification-preferences', [V1\ProfileController::class, 'notificationPreferences']);

        Route::get('/dashboard', [V1\DashboardController::class, 'show']);

        Route::apiResource('cards', V1\CardController::class);
        Route::apiResource('loyalty-accounts', V1\LoyaltyAccountController::class);
        Route::get('/loyalty-accounts/{id}/history', [V1\LoyaltyAccountController::class, 'history']);

        Route::get('/comparisons', [V1\ComparisonController::class, 'index']);
        Route::post('/comparisons', [V1\ComparisonController::class, 'store'])->middleware('throttle:compare');
        Route::get('/comparisons/{id}', [V1\ComparisonController::class, 'show']);

        Route::get('/travel/calculations', [V1\TravelController::class, 'index']);
        Route::post('/travel/calculations', [V1\TravelController::class, 'store'])->middleware('throttle:compare');
        Route::get('/travel/calculations/{id}', [V1\TravelController::class, 'show']);

        Route::apiResource('travel-goals', V1\GoalController::class);

        Route::get('/notifications', [V1\NotificationController::class, 'index']);
        Route::post('/notifications/read-all', [V1\NotificationController::class, 'readAll']);

        Route::get('/subscription', [V1\SubscriptionController::class, 'show']);

        Route::get('/support/tickets', [V1\SupportController::class, 'index']);
        Route::post('/support/tickets', [V1\SupportController::class, 'store'])->middleware('throttle:tickets');
        Route::get('/support/tickets/{reference}', [V1\SupportController::class, 'show']);
        Route::post('/support/tickets/{reference}/replies', [V1\SupportController::class, 'reply'])->middleware('throttle:tickets');

        Route::get('/privacy/exports', [V1\PrivacyController::class, 'exports']);
        Route::post('/privacy/exports', [V1\PrivacyController::class, 'requestExport'])->middleware('throttle:exports');
        Route::get('/privacy/exports/{id}/download', [V1\PrivacyController::class, 'download']);
        Route::post('/privacy/deletion', [V1\PrivacyController::class, 'requestDeletion'])->middleware('throttle:login');
        Route::delete('/privacy/deletion', [V1\PrivacyController::class, 'cancelDeletion']);

        Route::post('/assistant', [V1\AssistantController::class, 'ask'])->middleware('throttle:assistant');
    });
});
