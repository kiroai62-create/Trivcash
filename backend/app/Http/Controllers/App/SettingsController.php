<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Services\Privacy\PrivacyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public const NOTIFICATION_KEYS = [
        'reminders_email' => 'Points expiry and travel goal reminders',
        'support_email' => 'Replies to my support tickets',
        'billing_email' => 'Subscription and payment updates',
        'marketing_email' => 'Occasional product news (no third-party marketing)',
    ];

    public function profile(Request $request): View
    {
        return view('app.settings.profile', ['user' => $request->user()->load('profile')]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'city' => ['nullable', 'string', 'max:80'],
        ]);
        $user->update(['name' => $data['name']]);
        $user->profile()->updateOrCreate([], ['city' => $data['city'] ?? null]);

        return back()->with('success', 'Profile updated.');
    }

    public function notifications(Request $request): View
    {
        return view('app.settings.notifications', [
            'prefs' => $request->user()->profile?->notification_preferences ?? [],
            'keys' => self::NOTIFICATION_KEYS,
        ]);
    }

    public function updateNotifications(Request $request): RedirectResponse
    {
        $prefs = [];
        foreach (array_keys(self::NOTIFICATION_KEYS) as $key) {
            $prefs[$key] = $request->boolean($key);
        }
        $prefs['reminders'] = $request->boolean('reminders_in_app', true);
        $user = $request->user();
        $previous = $user->profile?->notification_preferences ?? [];
        $user->profile()->updateOrCreate([], ['notification_preferences' => $prefs]);
        if (($previous['marketing_email'] ?? false) !== $prefs['marketing_email']) {
            app(PrivacyService::class)->recordConsent($user, 'marketing_email', $prefs['marketing_email']);
        }

        return back()->with('success', 'Notification preferences saved.');
    }
}
