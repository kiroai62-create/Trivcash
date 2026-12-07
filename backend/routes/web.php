<?php

use App\Http\Controllers\App;
use App\Http\Controllers\Auth;
use App\Http\Controllers\Public;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public website
|--------------------------------------------------------------------------
*/
Route::get('/', [Public\PageController::class, 'home'])->name('home');
foreach (['features', 'how-it-works', 'travel-rewards', 'about'] as $page) {
    Route::get('/'.$page, [Public\PageController::class, 'show'])->defaults('page', $page)->name($page);
}
foreach (['privacy', 'terms', 'disclaimer', 'affiliate-disclosure'] as $page) {
    Route::get('/'.$page, [Public\PageController::class, 'legal'])->defaults('page', $page)->name($page);
}
Route::get('/pricing', [Public\PageController::class, 'pricing'])->name('pricing');
Route::get('/faq', [Public\PageController::class, 'faq'])->name('faq');
Route::get('/contact', [Public\ContactController::class, 'show'])->name('contact');
Route::post('/contact', [Public\ContactController::class, 'store'])->middleware('throttle:contact')->name('contact.store');

Route::get('/cards', [Public\CardController::class, 'index'])->middleware('throttle:search')->name('cards.index');
Route::get('/cards/compare', [Public\CardController::class, 'compare'])->name('cards.compare');
Route::get('/cards/{cardProduct:slug}', [Public\CardController::class, 'show'])->name('cards.show');

Route::get('/calculator', [Public\CalculatorController::class, 'show'])->name('calculator');
Route::post('/calculator', [Public\CalculatorController::class, 'calculate'])->middleware('throttle:compare')->name('calculator.calculate');

Route::get('/sitemap.xml', [Public\SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [Public\SeoController::class, 'robots'])->name('robots');

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [Auth\LoginController::class, 'create'])->name('login');
    Route::post('/login', [Auth\LoginController::class, 'store'])->middleware('throttle:login')->name('login.store');
    Route::get('/two-factor-challenge', [Auth\TwoFactorChallengeController::class, 'create'])->name('two-factor.challenge');
    Route::post('/two-factor-challenge', [Auth\TwoFactorChallengeController::class, 'store'])->middleware('throttle:mfa')->name('two-factor.verify');
    Route::get('/register', [Auth\RegisterController::class, 'create'])->name('register');
    Route::post('/register', [Auth\RegisterController::class, 'store'])->middleware('throttle:register')->name('register.store');
    Route::get('/forgot-password', [Auth\PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [Auth\PasswordResetController::class, 'email'])->middleware('throttle:password-reset')->name('password.email');
    Route::get('/reset-password/{token}', [Auth\PasswordResetController::class, 'reset'])->name('password.reset');
    Route::post('/reset-password', [Auth\PasswordResetController::class, 'update'])->middleware('throttle:password-reset')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [Auth\LoginController::class, 'destroy'])->name('logout');
    Route::get('/email/verify', [Auth\VerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [Auth\VerificationController::class, 'verify'])->middleware(['signed', 'throttle:verification'])->name('verification.verify');
    Route::post('/email/verification-notification', [Auth\VerificationController::class, 'send'])->middleware('throttle:verification')->name('verification.send');
    Route::get('/confirm-password', [Auth\ConfirmPasswordController::class, 'show'])->name('password.confirm');
    Route::post('/confirm-password', [Auth\ConfirmPasswordController::class, 'store'])->middleware('throttle:login');
});

/*
|--------------------------------------------------------------------------
| Customer application (session auth, verified email)
| Every record lookup is owner-scoped in the controller and checked by policy.
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified'])->prefix('app')->name('app.')->group(function () {
    Route::get('/', [App\DashboardController::class, 'index'])->name('dashboard');

    Route::resource('cards', App\CardController::class)->parameters(['cards' => 'card']);
    Route::resource('rewards', App\RewardController::class)->parameters(['rewards' => 'account']);

    Route::get('/compare', [App\CompareController::class, 'index'])->name('compare.index');
    Route::post('/compare', [App\CompareController::class, 'store'])->middleware('throttle:compare')->name('compare.store');
    Route::get('/compare/history', [App\CompareController::class, 'history'])->name('compare.history');
    Route::get('/compare/{comparison}', [App\CompareController::class, 'show'])->name('compare.show');

    Route::get('/offers', [App\OfferController::class, 'index'])->middleware('throttle:search')->name('offers.index');
    Route::get('/offers/{offer}', [App\OfferController::class, 'show'])->name('offers.show');
    Route::post('/my-offers', [App\OfferController::class, 'storeUserOffer'])->name('my-offers.store');
    Route::delete('/my-offers/{userOffer}', [App\OfferController::class, 'destroyUserOffer'])->name('my-offers.destroy');

    Route::get('/travel', [App\TravelController::class, 'index'])->name('travel.index');
    Route::post('/travel', [App\TravelController::class, 'store'])->middleware('throttle:compare')->name('travel.store');
    Route::get('/travel/{calculation}', [App\TravelController::class, 'show'])->name('travel.show');

    Route::resource('goals', App\GoalController::class)->parameters(['goals' => 'goal']);

    Route::get('/assistant', [App\AssistantController::class, 'index'])->name('assistant.index');
    Route::post('/assistant', [App\AssistantController::class, 'ask'])->middleware('throttle:assistant')->name('assistant.ask');

    Route::get('/support', [App\SupportController::class, 'index'])->name('support.index');
    Route::get('/support/new', [App\SupportController::class, 'create'])->name('support.create');
    Route::post('/support', [App\SupportController::class, 'store'])->middleware('throttle:tickets')->name('support.store');
    Route::get('/support/{ticket:reference}', [App\SupportController::class, 'show'])->name('support.show');
    Route::post('/support/{ticket:reference}/reply', [App\SupportController::class, 'reply'])->middleware('throttle:tickets')->name('support.reply');

    Route::get('/billing', [App\BillingController::class, 'index'])->name('billing');
    Route::post('/billing/checkout/{plan:code}', [App\BillingController::class, 'checkout'])->name('billing.checkout');
    Route::post('/billing/cancel', [App\BillingController::class, 'cancel'])->name('billing.cancel');
    Route::post('/billing/refunds', [App\BillingController::class, 'requestRefund'])->name('billing.refund');

    Route::get('/notifications', [App\NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [App\NotificationController::class, 'readAll'])->name('notifications.read-all');

    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('/profile', [App\SettingsController::class, 'profile'])->name('profile');
        Route::put('/profile', [App\SettingsController::class, 'updateProfile'])->name('profile.update');
        Route::get('/security', [App\SecurityController::class, 'show'])->name('security');
        Route::put('/password', [App\SecurityController::class, 'updatePassword'])->middleware('throttle:login')->name('password');
        Route::post('/sessions/logout-others', [App\SecurityController::class, 'logoutOthers'])->middleware('throttle:login')->name('sessions.logout-others');
        Route::delete('/tokens/{tokenId}', [App\SecurityController::class, 'revokeToken'])->name('tokens.revoke');
        Route::post('/mfa', [App\SecurityController::class, 'startMfa'])->middleware('throttle:login')->name('mfa.start');
        Route::post('/mfa/confirm', [App\SecurityController::class, 'confirmMfa'])->middleware('throttle:mfa')->name('mfa.confirm');
        Route::delete('/mfa', [App\SecurityController::class, 'disableMfa'])->middleware('throttle:login')->name('mfa.disable');
        Route::get('/notifications', [App\SettingsController::class, 'notifications'])->name('notifications');
        Route::put('/notifications', [App\SettingsController::class, 'updateNotifications'])->name('notifications.update');
        Route::get('/privacy', [App\PrivacyController::class, 'show'])->name('privacy');
        Route::put('/privacy', [App\PrivacyController::class, 'updatePreferences'])->name('privacy.update');
        Route::post('/exports', [App\PrivacyController::class, 'requestExport'])->middleware('throttle:exports')->name('exports.store');
        Route::get('/exports/{export}/download', [App\PrivacyController::class, 'download'])->middleware('password.confirm')->name('exports.download');
        Route::post('/deletion', [App\PrivacyController::class, 'requestDeletion'])->middleware('throttle:login')->name('deletion.store');
        Route::delete('/deletion', [App\PrivacyController::class, 'cancelDeletion'])->name('deletion.cancel');
    });
});
