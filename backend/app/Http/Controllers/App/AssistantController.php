<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Integrations\IntegrationUnavailable;
use App\Models\AssistantUsage;
use App\Services\Assistant\AssistantService;
use App\Services\Billing\EntitlementService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssistantController extends Controller
{
    public function index(Request $request, AssistantService $assistant, EntitlementService $entitlements): View
    {
        return view('app.assistant', [
            'available' => $assistant->available(),
            'entitled' => $entitlements->enabled($request->user(), 'assistant.daily'),
            'answer' => null,
            'question' => null,
        ]);
    }

    public function ask(Request $request, AssistantService $assistant, EntitlementService $entitlements): View
    {
        $user = $request->user();
        $data = $request->validate(['question' => ['required', 'string', 'min:3', 'max:'.AssistantService::MAX_QUESTION_CHARS]]);
        $entitlements->ensureWithinLimit($user, 'assistant.daily', AssistantUsage::where('user_id', $user->id)->where('created_at', '>=', now()->startOfDay())->count());

        try {
            $answer = $assistant->ask($user, $data['question']);
        } catch (IntegrationUnavailable $e) {
            $answer = ['status' => 'unavailable', 'answer' => null, 'sources' => [], 'notice' => $e->getMessage()];
        }

        return view('app.assistant', [
            'available' => $assistant->available(),
            'entitled' => true,
            'answer' => $answer,
            'question' => $data['question'],
        ]);
    }
}
