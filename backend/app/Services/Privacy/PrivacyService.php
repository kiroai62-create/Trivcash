<?php

namespace App\Services\Privacy;

use App\Jobs\GenerateDataExport;
use App\Models\AccountDeletionRequest;
use App\Models\ConsentRecord;
use App\Models\DataExportRequest;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\AccountDeletionScheduled;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PrivacyService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function requestExport(User $user): DataExportRequest
    {
        $pending = $user->dataExports()->whereIn('status', ['pending', 'processing'])->first();
        if ($pending) {
            return $pending;
        }
        $request = $user->dataExports()->create(['status' => 'pending']);
        GenerateDataExport::dispatch($request->id);
        $this->audit->log('privacy.export_requested', $request, [], $user);

        return $request;
    }

    public function requestDeletion(User $user, ?string $reason, string $channel = 'web'): AccountDeletionRequest
    {
        if ($existing = $user->pendingDeletion()) {
            return $existing;
        }

        return DB::transaction(function () use ($user, $reason, $channel) {
            $req = $user->deletionRequests()->create([
                'status' => 'pending',
                'reason' => $reason ? mb_substr($reason, 0, 500) : null,
                'scheduled_for' => now()->addDays((int) config('trivcash.privacy.deletion_grace_days')),
            ]);
            $user->status = User::STATUS_PENDING_DELETION;
            $user->save();
            $this->recordConsent($user, 'account_deletion_requested', true, $channel);
            $this->audit->log('privacy.deletion_requested', $req, [], $user);
            $user->notify(new AccountDeletionScheduled($req));

            return $req;
        });
    }

    public function cancelDeletion(User $user): void
    {
        $req = $user->pendingDeletion();
        if (! $req) {
            throw ValidationException::withMessages(['deletion' => 'There is no pending deletion request.']);
        }
        DB::transaction(function () use ($user, $req) {
            $req->update(['status' => 'cancelled', 'cancelled_at' => now()]);
            $user->status = User::STATUS_ACTIVE;
            $user->save();
            $this->audit->log('privacy.deletion_cancelled', $req, [], $user);
        });
    }

    /**
     * Permanently delete a user's personal data. Payment records are kept for
     * statutory accounting but detached from the person.
     */
    public function purge(User $user): void
    {
        DB::transaction(function () use ($user) {
            foreach ($user->dataExports as $export) {
                if ($export->file_path) {
                    Storage::disk('exports')->delete($export->file_path);
                }
            }
            Payment::where('user_id', $user->id)->update(['user_id' => null]);
            $user->tokens()->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            DB::table('notifications')->where('notifiable_type', User::class)->where('notifiable_id', $user->id)->delete();
            $id = $user->id;
            $user->delete(); // cascades to cards, balances, goals, comparisons, tickets, consents, etc.
            $this->audit->log('privacy.account_purged', null, ['user_id' => $id]);
        });
    }

    public function recordConsent(User $user, string $key, bool $granted, string $channel = 'web'): ConsentRecord
    {
        $record = new ConsentRecord([
            'consent_key' => $key,
            'granted' => $granted,
            'policy_version' => config('trivcash.privacy.policy_version'),
            'ip_hash' => self::ipHash(request()?->ip()),
            'channel' => $channel,
        ]);
        $record->user_id = $user->id;
        $record->created_at = now();
        $record->save();

        return $record;
    }

    public static function ipHash(?string $ip): ?string
    {
        if (! $ip) {
            return null;
        }
        $key = config('services.ip_hash_key') ?: config('app.key');

        return hash_hmac('sha256', $ip, (string) $key);
    }
}
