<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Services\Audit\AuditLogger;
use App\Services\Privacy\PrivacyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivacyController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();

        return view('app.settings.privacy', [
            'user' => $user,
            'prefs' => $user->profile?->privacy_preferences ?? [],
            'exports' => $user->dataExports()->latest()->limit(5)->get(),
            'deletion' => $user->pendingDeletion(),
            'consents' => $user->consents()->latest('created_at')->limit(30)->get(),
            'graceDays' => config('trivcash.privacy.deletion_grace_days'),
        ]);
    }

    public function updatePreferences(Request $request, PrivacyService $privacy): RedirectResponse
    {
        $user = $request->user();
        $prefs = ['ai_assistant' => $request->boolean('ai_assistant'), 'save_comparisons' => $request->boolean('save_comparisons', true)];
        $previous = $user->profile?->privacy_preferences ?? [];
        $user->profile()->updateOrCreate([], ['privacy_preferences' => $prefs]);
        if (($previous['ai_assistant'] ?? false) !== $prefs['ai_assistant']) {
            $privacy->recordConsent($user, 'ai_assistant', $prefs['ai_assistant']);
        }

        return back()->with('success', 'Privacy preferences saved.');
    }

    public function requestExport(Request $request, PrivacyService $privacy): RedirectResponse
    {
        $privacy->requestExport($request->user());

        return back()->with('success', 'We are preparing your export. You will get a notification when it is ready to download.');
    }

    public function download(Request $request, string $export, AuditLogger $audit): StreamedResponse
    {
        $export = $this->owned($request->user()->dataExports(), $export, 'download');
        abort_unless($export->isDownloadable(), 404);
        abort_unless(Storage::disk('exports')->exists($export->file_path), 404);
        $export->update(['downloaded_at' => now()]);
        $audit->log('privacy.export_downloaded', $export, [], $request->user());

        return Storage::disk('exports')->download($export->file_path, 'trivcash-export-'.$export->created_at->format('Y-m-d').'.zip', [
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function requestDeletion(Request $request, PrivacyService $privacy): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password:web'],
            'confirm' => ['required', 'in:DELETE'],
            'reason' => ['nullable', 'string', 'max:500'],
        ], ['confirm.in' => 'Type DELETE in capital letters to confirm.']);
        $req = $privacy->requestDeletion($request->user(), $request->input('reason'));

        return back()->with('warning', 'Your account is scheduled for deletion on '.$req->scheduled_for->format('j M Y').'. You can cancel until then.');
    }

    public function cancelDeletion(Request $request, PrivacyService $privacy): RedirectResponse
    {
        $privacy->cancelDeletion($request->user());

        return back()->with('success', 'Account deletion cancelled.');
    }
}
