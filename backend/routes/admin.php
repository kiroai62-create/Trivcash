<?php

use App\Http\Controllers\Admin;
use Illuminate\Support\Facades\Route;

/*
| Admin panel. Mounted at /{ADMIN_PATH} (default "admin") or on ADMIN_DOMAIN.
| Every route below the login requires: admin guard + active + MFA passed,
| then a specific permission. Sensitive changes also require recent re-authentication.
*/

Route::middleware('guest:admin')->group(function () {
    Route::get('/login', [Admin\AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [Admin\AuthController::class, 'login'])->middleware('throttle:admin-login')->name('login.store');
});

Route::middleware('admin.auth')->group(function () {
    Route::get('/mfa/setup', [Admin\AuthController::class, 'showMfaSetup'])->name('mfa.setup');
    Route::post('/mfa/setup', [Admin\AuthController::class, 'confirmMfaSetup'])->middleware('throttle:mfa')->name('mfa.setup.confirm');
    Route::get('/mfa', [Admin\AuthController::class, 'showMfaChallenge'])->name('mfa.challenge');
    Route::post('/mfa', [Admin\AuthController::class, 'verifyMfa'])->middleware('throttle:mfa')->name('mfa.verify');
    Route::post('/logout', [Admin\AuthController::class, 'logout'])->name('logout');
    Route::get('/confirm', [Admin\AuthController::class, 'showReauth'])->name('reauth');
    Route::post('/confirm', [Admin\AuthController::class, 'reauth'])->middleware('throttle:mfa')->name('reauth.store');

    Route::get('/', [Admin\DashboardController::class, 'index'])->middleware('admin.can:dashboard.view')->name('dashboard');
    Route::get('/freshness', [Admin\DashboardController::class, 'freshness'])->middleware('admin.can:catalogue.view')->name('freshness');

    // Users
    Route::middleware('admin.can:users.view')->group(function () {
        Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index');
        Route::get('/users/{user}', [Admin\UserController::class, 'show'])->name('users.show');
    });
    Route::middleware(['admin.can:users.manage', 'admin.reauth'])->group(function () {
        Route::post('/users/{user}/suspend', [Admin\UserController::class, 'suspend'])->name('users.suspend');
        Route::post('/users/{user}/unsuspend', [Admin\UserController::class, 'unsuspend'])->name('users.unsuspend');
    });

    // Reward rules workflow
    Route::middleware('admin.can:rules.view')->group(function () {
        Route::get('/rules', [Admin\RuleController::class, 'index'])->name('rules.index');
        Route::get('/rules/{rule}', [Admin\RuleController::class, 'show'])->whereNumber('rule')->name('rules.show');
        Route::post('/rule-versions/{version}/test', [Admin\RuleController::class, 'test'])->name('rules.versions.test');
    });
    Route::middleware('admin.can:rules.edit')->group(function () {
        Route::get('/rules/create', [Admin\RuleController::class, 'create'])->name('rules.create');
        Route::post('/rules', [Admin\RuleController::class, 'store'])->name('rules.store');
        Route::get('/rule-versions/{version}/edit', [Admin\RuleController::class, 'editVersion'])->name('rules.versions.edit');
        Route::put('/rule-versions/{version}', [Admin\RuleController::class, 'updateVersion'])->name('rules.versions.update');
        Route::post('/rule-versions/{version}/draft', [Admin\RuleController::class, 'newDraft'])->name('rules.versions.draft');
        Route::post('/rule-versions/{version}/submit', [Admin\RuleController::class, 'submit'])->name('rules.versions.submit');
    });
    Route::middleware('admin.can:rules.publish')->group(function () {
        Route::post('/rule-versions/{version}/publish', [Admin\RuleController::class, 'publish'])->name('rules.versions.publish');
        Route::post('/rule-versions/{version}/reject', [Admin\RuleController::class, 'reject'])->name('rules.versions.reject');
        Route::middleware('admin.reauth')->group(function () {
            Route::post('/rule-versions/{version}/disable', [Admin\RuleController::class, 'disable'])->name('rules.versions.disable');
            Route::post('/rule-versions/{version}/rollback', [Admin\RuleController::class, 'rollback'])->name('rules.versions.rollback');
        });
    });

    // Support
    Route::middleware('admin.can:support.view')->group(function () {
        Route::get('/support', [Admin\SupportController::class, 'index'])->name('support.index');
        Route::get('/support/{ticket:reference}', [Admin\SupportController::class, 'show'])->name('support.show');
    });
    Route::middleware('admin.can:support.reply')->group(function () {
        Route::post('/support/{ticket:reference}/reply', [Admin\SupportController::class, 'reply'])->name('support.reply');
        Route::put('/support/{ticket:reference}', [Admin\SupportController::class, 'update'])->name('support.update');
    });

    // Platform
    Route::get('/integrations', [Admin\IntegrationController::class, 'index'])->middleware('admin.can:integrations.view')->name('integrations.index');
    Route::middleware(['admin.can:integrations.manage', 'admin.reauth'])->group(function () {
        Route::post('/integrations/{key}/toggle', [Admin\IntegrationController::class, 'toggle'])->name('integrations.toggle');
        Route::post('/integrations/{key}/check', [Admin\IntegrationController::class, 'check'])->name('integrations.check');
    });
    Route::get('/flags', [Admin\FlagController::class, 'index'])->middleware('admin.can:flags.manage')->name('flags.index');
    Route::put('/flags/{flag}', [Admin\FlagController::class, 'update'])->middleware(['admin.can:flags.manage', 'admin.reauth'])->name('flags.update');
    Route::get('/jobs', [Admin\JobController::class, 'index'])->middleware('admin.can:jobs.view')->name('jobs.index');
    Route::post('/jobs/{uuid}/retry', [Admin\JobController::class, 'retry'])->middleware(['admin.can:jobs.manage', 'admin.reauth'])->name('jobs.retry');
    Route::get('/audit', [Admin\AuditController::class, 'index'])->middleware('admin.can:audit.view')->name('audit.index');
    Route::middleware(['admin.can:admins.manage', 'admin.reauth'])->group(function () {
        Route::get('/admins', [Admin\AdminUserController::class, 'index'])->name('admins.index');
        Route::post('/admins', [Admin\AdminUserController::class, 'store'])->name('admins.store');
        Route::put('/admins/{admin}', [Admin\AdminUserController::class, 'update'])->name('admins.update');
    });

    // Generic catalogue/content resources (permissions are checked per resource in the controller).
    Route::get('/r/{resource}', [Admin\ResourceController::class, 'index'])->name('resources.index');
    Route::get('/r/{resource}/create', [Admin\ResourceController::class, 'create'])->name('resources.create');
    Route::get('/r/{resource}/{id}/edit', [Admin\ResourceController::class, 'edit'])->whereNumber('id')->name('resources.edit');
    Route::post('/r/{resource}/{id}/verify', [Admin\ResourceController::class, 'verify'])->whereNumber('id')->name('resources.verify');
    Route::middleware('admin.reauth.for-resource')->group(function () {
        Route::post('/r/{resource}', [Admin\ResourceController::class, 'store'])->name('resources.store');
        Route::put('/r/{resource}/{id}', [Admin\ResourceController::class, 'update'])->whereNumber('id')->name('resources.update');
        Route::delete('/r/{resource}/{id}', [Admin\ResourceController::class, 'destroy'])->whereNumber('id')->name('resources.destroy');
    });
});
