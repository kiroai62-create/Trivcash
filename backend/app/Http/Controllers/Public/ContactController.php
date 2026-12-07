<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Services\Privacy\PrivacyService;
use App\Services\Security\SensitiveDataDetector;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ContactController extends Controller
{
    public const TOPICS = ['general' => 'General question', 'account' => 'My account', 'data' => 'Card or offer data is wrong', 'partnership' => 'Partnership', 'privacy' => 'Privacy request', 'press' => 'Press'];

    public function show(): View
    {
        return view('public.contact', ['topics' => self::TOPICS]);
    }

    public function store(Request $request): RedirectResponse
    {
        // Honeypot: real users never fill this hidden field.
        if (filled($request->input('website'))) {
            return back()->with('success', 'Thanks, your message has been received.');
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:191'],
            'topic' => ['required', 'in:'.implode(',', array_keys(self::TOPICS))],
            'message' => ['required', 'string', 'min:10', 'max:4000'],
        ]);
        if ($problems = SensitiveDataDetector::problems($data['message'])) {
            throw ValidationException::withMessages(['message' => $problems]);
        }
        ContactMessage::create($data + ['ip_hash' => PrivacyService::ipHash($request->ip()), 'status' => 'new']);

        return back()->with('success', 'Thanks, your message has been received. '.config('trivcash.support.response_time_text'));
    }
}
