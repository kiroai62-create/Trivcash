<?php

namespace App\Console;

use App\Models\AccountDeletionRequest;
use App\Models\AuditLog;
use App\Models\DataExportRequest;
use App\Models\JobHeartbeat;
use App\Models\Offer;
use App\Models\PurchaseComparison;
use App\Models\UserReminder;
use App\Notifications\ReminderDue;
use App\Services\Privacy\PrivacyService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Scheduled maintenance tasks. Each records a heartbeat so the admin
 * "Background jobs" page can show whether the scheduler is actually running.
 */
class Maintenance
{
    public static function run(string $name, callable $task): void
    {
        try {
            $message = $task();
            JobHeartbeat::updateOrCreate(['name' => $name], ['last_ran_at' => now(), 'last_status' => 'ok', 'last_message' => mb_substr((string) $message, 0, 255)]);
        } catch (\Throwable $e) {
            Log::error('scheduler.task_failed', ['task' => $name, 'error' => class_basename($e)]);
            JobHeartbeat::updateOrCreate(['name' => $name], ['last_ran_at' => now(), 'last_status' => 'failed', 'last_message' => class_basename($e)]);
            throw $e;
        }
    }

    public static function expireOffers(): string
    {
        $n = Offer::where('status', 'active')->whereNotNull('ends_at')->where('ends_at', '<', now())->update(['status' => 'expired']);

        return "{$n} offer(s) expired";
    }

    public static function pruneExports(): string
    {
        $n = 0;
        DataExportRequest::where('status', 'ready')->where('expires_at', '<', now())->each(function (DataExportRequest $e) use (&$n) {
            if ($e->file_path) {
                Storage::disk('exports')->delete($e->file_path);
            }
            $e->update(['status' => 'expired', 'file_path' => null]);
            $n++;
        });

        return "{$n} export(s) removed";
    }

    public static function purgeDeletedAccounts(PrivacyService $privacy): string
    {
        $n = 0;
        AccountDeletionRequest::with('user')->where('status', 'pending')->where('scheduled_for', '<=', now())->each(function ($req) use ($privacy, &$n) {
            if ($req->user) {
                $privacy->purge($req->user); // cascades the request row too
                $n++;
            }
        });

        return "{$n} account(s) deleted";
    }

    public static function sendReminders(): string
    {
        $n = 0;
        UserReminder::with('user')->whereNull('sent_at')->whereDate('remind_on', '<=', now())->limit(500)->each(function (UserReminder $r) use (&$n) {
            if ($r->user && $r->user->isActive()) {
                $prefs = $r->user->profile?->notification_preferences ?? [];
                if (($prefs['reminders'] ?? true) !== false) {
                    $r->user->notify(new ReminderDue($r));
                }
            }
            $r->update(['sent_at' => now()]);
            $n++;
        });

        return "{$n} reminder(s) processed";
    }

    public static function pruneRetention(): string
    {
        $audit = AuditLog::where('created_at', '<', now()->subDays((int) config('trivcash.privacy.audit_log_retention_days')))->delete();
        $comparisons = PurchaseComparison::where('created_at', '<', now()->subDays((int) config('trivcash.privacy.comparison_retention_days')))->delete();

        return "{$audit} audit log(s), {$comparisons} comparison(s) pruned";
    }
}
