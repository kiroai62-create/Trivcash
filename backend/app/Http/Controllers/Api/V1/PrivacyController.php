<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Audit\AuditLogger;
use App\Services\Privacy\PrivacyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivacyController extends Controller
{
    public function exports(Request $request): JsonResponse
    {
        return Present::ok($request->user()->dataExports()->latest()->limit(5)->get()->map(fn ($e) => [
            'id' => $e->id, 'status' => $e->isDownloadable() ? 'ready' : ($e->status === 'ready' ? 'expired' : $e->status),
            'created_at' => Present::date($e->created_at), 'expires_at' => Present::date($e->expires_at),
        ]));
    }

    public function requestExport(Request $request, PrivacyService $privacy): JsonResponse
    {
        $e = $privacy->requestExport($request->user());

        return Present::ok(['id' => $e->id, 'status' => $e->status], [], 202);
    }

    /** Requires the bearer token of the owner; no shareable link is ever issued. */
    public function download(Request $request, string $id, AuditLogger $audit): StreamedResponse
    {
        $export = $this->owned($request->user()->dataExports(), $id, 'download');
        abort_unless($export->isDownloadable() && Storage::disk('exports')->exists($export->file_path), 404);
        $export->update(['downloaded_at' => now()]);
        $audit->log('privacy.export_downloaded', $export, ['channel' => 'mobile'], $request->user());

        return Storage::disk('exports')->download($export->file_path, 'trivcash-export.zip', ['Cache-Control' => 'no-store, private']);
    }

    public function requestDeletion(Request $request, PrivacyService $privacy): JsonResponse
    {
        $request->validate(['password' => ['required', 'string'], 'confirm' => ['required', 'in:DELETE'], 'reason' => ['nullable', 'string', 'max:500']]);
        if (! Hash::check($request->input('password'), $request->user()->password)) {
            throw ValidationException::withMessages(['password' => 'That password is not correct.']);
        }
        $req = $privacy->requestDeletion($request->user(), $request->input('reason'), 'mobile');

        return Present::ok(['status' => 'pending', 'scheduled_for' => Present::date($req->scheduled_for)], [], 202);
    }

    public function cancelDeletion(Request $request, PrivacyService $privacy): JsonResponse
    {
        $privacy->cancelDeletion($request->user());

        return Present::ok(['status' => 'cancelled']);
    }
}
