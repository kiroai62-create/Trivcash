<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JobHeartbeat;
use App\Models\WebhookEvent;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class JobController extends Controller
{
    public function index(): View
    {
        return view('admin.jobs', [
            'heartbeats' => JobHeartbeat::orderBy('name')->get(),
            'pending' => DB::table('jobs')->selectRaw('queue, count(*) as total, min(created_at) as oldest')->groupBy('queue')->get(),
            'failed' => DB::table('failed_jobs')->orderByDesc('failed_at')->limit(50)->get(['id', 'uuid', 'queue', 'failed_at', 'exception'])
                ->map(fn ($j) => ['id' => $j->id, 'uuid' => $j->uuid, 'queue' => $j->queue, 'failed_at' => $j->failed_at, 'error' => mb_substr(strtok((string) $j->exception, "\n"), 0, 240)]),
            'webhooks' => WebhookEvent::latest()->limit(30)->get(['id', 'provider', 'event_type', 'status', 'attempts', 'error', 'created_at']),
        ]);
    }

    public function retry(string $uuid, AuditLogger $audit): RedirectResponse
    {
        abort_unless(preg_match('/^[0-9a-f-]{36}$/i', $uuid), 404);
        Artisan::call('queue:retry', ['id' => [$uuid]]);
        $audit->log('admin.job_retried', null, ['uuid' => $uuid]);

        return back()->with('success', 'Job queued for retry.');
    }
}
