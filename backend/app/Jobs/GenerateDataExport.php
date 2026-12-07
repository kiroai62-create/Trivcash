<?php

namespace App\Jobs;

use App\Models\DataExportRequest;
use App\Notifications\DataExportReady;
use App\Support\CsvSafe;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

/**
 * Builds a ZIP with JSON and CSV copies of a user's data on the private
 * "exports" disk. The file is only reachable through an authorised download route.
 */
class GenerateDataExport implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 300;

    public function __construct(public int $exportId) {}

    public function backoff(): array
    {
        return [30, 120, 600];
    }

    public function handle(): void
    {
        $export = DataExportRequest::with('user')->find($this->exportId);
        if (! $export || ! $export->user || ! in_array($export->status, ['pending', 'failed', 'processing'], true)) {
            return;
        }
        $export->update(['status' => 'processing']);
        $user = $export->user;

        $data = [
            'generated_at' => now()->toIso8601String(),
            'note' => 'Balances and offers you entered manually are included as you entered them. They were not verified by your bank.',
            'profile' => $user->only(['name', 'email', 'locale', 'created_at', 'email_verified_at']) + ['mfa_enabled' => $user->hasMfaEnabled()],
            'preferences' => $user->profile?->only(['city', 'notification_preferences', 'privacy_preferences']),
            'cards' => $user->cards()->with('cardProduct:id,name')->get()->map(fn ($c) => [
                'card' => $c->cardProduct->name, 'nickname' => $c->nickname, 'added_at' => $c->created_at?->toIso8601String(),
            ]),
            'loyalty_accounts' => $user->loyaltyAccounts()->with('programme:id,name', 'entries')->get()->map(fn ($a) => [
                'programme' => $a->programme->name, 'label' => $a->label, 'balance_points' => $a->balance_points,
                'balance_source' => $a->balance_source, 'balance_as_of' => $a->balance_as_of?->toDateString(),
                'expiry_date' => $a->expiry_date?->toDateString(), 'expiring_points' => $a->expiring_points,
                'history' => $a->entries->map(fn ($e) => $e->only(['balance_after', 'delta', 'source', 'note', 'recorded_on'])),
            ]),
            'comparisons' => $user->comparisons()->latest()->limit(1000)->get(['id', 'amount_paise', 'payment_method', 'decision', 'created_at', 'result']),
            'travel_calculations' => $user->travelCalculations()->latest()->limit(1000)->get(),
            'travel_goals' => $user->travelGoals()->get(),
            'user_offers' => $user->userOffers()->get(),
            'subscriptions' => $user->subscriptions()->with('plan:id,name')->get(),
            'payments' => $user->payments()->get(['receipt_number', 'amount_paise', 'tax_paise', 'currency', 'status', 'paid_at']),
            'support_tickets' => $user->supportTickets()->with('publicMessages')->get(),
            'consents' => $user->consents()->get(['consent_key', 'granted', 'policy_version', 'channel', 'created_at']),
        ];

        $dir = 'user-'.$user->id;
        $name = $dir.'/trivcash-export-'.now()->format('Ymd-His').'-'.Str::random(16).'.zip';
        $tmp = tempnam(sys_get_temp_dir(), 'tcx');
        $zip = new ZipArchive;
        $zip->open($tmp, ZipArchive::OVERWRITE);
        $zip->addFromString('trivcash-data.json', json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $zip->addFromString('cards.csv', CsvSafe::build(['card', 'nickname', 'added_at'], collect($data['cards'])->map(fn ($r) => array_values($r))));
        $zip->addFromString('balances.csv', CsvSafe::build(
            ['programme', 'label', 'balance_points', 'source', 'as_of', 'expiry_date'],
            collect($data['loyalty_accounts'])->map(fn ($a) => [$a['programme'], $a['label'], $a['balance_points'], $a['balance_source'], $a['balance_as_of'], $a['expiry_date']])
        ));
        $zip->close();

        Storage::disk('exports')->put($name, file_get_contents($tmp));
        $size = filesize($tmp);
        @unlink($tmp);

        $export->update([
            'status' => 'ready',
            'file_path' => $name,
            'file_size' => $size,
            'ready_at' => now(),
            'expires_at' => now()->addHours((int) config('trivcash.privacy.export_ttl_hours')),
        ]);
        $user->notify(new DataExportReady($export));
    }

    public function failed(\Throwable $e): void
    {
        DataExportRequest::whereKey($this->exportId)->update(['status' => 'failed']);
    }
}
