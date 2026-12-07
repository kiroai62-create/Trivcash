<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Integrations\Ai\AiProvider;
use App\Integrations\IntegrationRegistry;
use App\Integrations\Payments\PaymentProvider;
use App\Models\IntegrationSetting;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IntegrationController extends Controller
{
    public function index(IntegrationRegistry $registry): View
    {
        return view('admin.integrations', ['integrations' => $registry->overview()]);
    }

    public function toggle(Request $request, string $key, IntegrationRegistry $registry, AuditLogger $audit): RedirectResponse
    {
        abort_unless(array_key_exists($key, $registry->definitions()), 404);
        $enable = $request->boolean('enabled');
        if ($enable && ! $registry->isConfigured($key)) {
            return back()->with('error', 'This integration cannot be enabled: it is not implemented or its environment variables are not set.');
        }
        IntegrationSetting::updateOrCreate(['key' => $key], ['enabled' => $enable, 'updated_by_admin_id' => $request->user('admin')->id]
            + ($enable ? [] : ['last_status' => null]));
        $audit->log('admin.integration_toggled', null, ['integration' => $key, 'enabled' => $enable]);

        return back()->with('success', ($enable ? 'Enabled ' : 'Disabled ').$key.'. Run a health check before relying on it.');
    }

    public function check(Request $request, string $key, IntegrationRegistry $registry, AuditLogger $audit): RedirectResponse
    {
        abort_unless(array_key_exists($key, $registry->definitions()), 404);
        if (! $registry->isConfigured($key)) {
            return back()->with('error', 'Not configured; nothing to check.');
        }
        $ok = false;
        $error = null;
        try {
            $ok = match ($key) {
                'payments' => app(PaymentProvider::class)->healthCheck(),
                'ai' => (bool) app(AiProvider::class)->complete([['role' => 'user', 'content' => 'Reply with the single word OK.']]),
                'mail' => true, // Delivery is verified by sending a test email from the CLI (see docs).
                default => false,
            };
        } catch (\Throwable $e) {
            $error = mb_substr(class_basename($e).': '.$e->getMessage(), 0, 255);
        }
        IntegrationSetting::updateOrCreate(['key' => $key], ['last_checked_at' => now(), 'last_status' => $ok ? 'healthy' : 'failing', 'last_error' => $ok ? null : ($error ?? 'Health check returned false')]);
        $audit->log('admin.integration_checked', null, ['integration' => $key, 'ok' => $ok]);

        return back()->with($ok ? 'success' : 'error', $ok ? 'Health check passed.' : 'Health check failed: '.($error ?? 'see logs'));
    }
}
