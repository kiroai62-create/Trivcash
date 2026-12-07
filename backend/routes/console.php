<?php

use App\Console\Maintenance;
use App\Services\Privacy\PrivacyService;
use Illuminate\Support\Facades\Schedule;

/*
 * Scheduler. Run `php artisan schedule:work` locally or a cron entry in production:
 *   * * * * * cd /var/www/trivcash/backend && php artisan schedule:run >> /dev/null 2>&1
 */
Schedule::call(fn () => Maintenance::run('expire_offers', fn () => Maintenance::expireOffers()))
    ->name('expire_offers')->hourly()->withoutOverlapping()->onOneServer();

Schedule::call(fn () => Maintenance::run('send_reminders', fn () => Maintenance::sendReminders()))
    ->name('send_reminders')->dailyAt('09:00')->timezone('Asia/Kolkata')->withoutOverlapping()->onOneServer();

Schedule::call(fn () => Maintenance::run('prune_exports', fn () => Maintenance::pruneExports()))
    ->name('prune_exports')->hourly()->withoutOverlapping()->onOneServer();

Schedule::call(fn () => Maintenance::run('purge_deleted_accounts', fn () => Maintenance::purgeDeletedAccounts(app(PrivacyService::class))))
    ->name('purge_deleted_accounts')->dailyAt('02:30')->timezone('Asia/Kolkata')->withoutOverlapping()->onOneServer();

Schedule::call(fn () => Maintenance::run('prune_retention', fn () => Maintenance::pruneRetention()))
    ->name('prune_retention')->weeklyOn(0, '03:00')->timezone('Asia/Kolkata')->withoutOverlapping()->onOneServer();

Schedule::command('sanctum:prune-expired --hours=24')->daily();
Schedule::command('queue:prune-failed --hours=720')->daily();
Schedule::call(fn () => Maintenance::run('scheduler_heartbeat', fn () => 'ok'))->name('scheduler_heartbeat')->everyFiveMinutes();
