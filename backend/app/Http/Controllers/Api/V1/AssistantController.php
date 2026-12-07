<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AssistantUsage;
use App\Services\Assistant\AssistantService;
use App\Services\Billing\EntitlementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AssistantController extends Controller
{
    public function ask(Request $request, AssistantService $assistant, EntitlementService $entitlements): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate(['question' => ['required', 'string', 'min:3', 'max:'.AssistantService::MAX_QUESTION_CHARS]]);
        $entitlements->ensureWithinLimit($user, 'assistant.daily', AssistantUsage::where('user_id', $user->id)->where('created_at', '>=', now()->startOfDay())->count());

        return Present::ok($assistant->ask($user, $data['question'])); // IntegrationUnavailable → 503 via exception handler
    }
}
