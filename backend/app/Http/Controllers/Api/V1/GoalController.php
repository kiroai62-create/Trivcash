<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\App\GoalController as WebGoal;
use App\Http\Controllers\Controller;
use App\Services\Billing\EntitlementService;
use App\Services\Travel\TravelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GoalController extends Controller
{
    public function index(Request $request, TravelService $travel): JsonResponse
    {
        return Present::ok($request->user()->travelGoals()->with('targetProgramme', 'loyaltyAccounts')->latest()->get()
            ->map(fn ($g) => Present::goal($g, $travel->goalProgress($g))));
    }

    public function store(Request $request, EntitlementService $entitlements, TravelService $travel): JsonResponse
    {
        $user = $request->user();
        $entitlements->ensureWithinLimit($user, 'goals.max', $user->travelGoals()->where('status', 'active')->count());
        $data = WebGoal::validated($request);
        $goal = $user->travelGoals()->create($data['goal']);
        $goal->loyaltyAccounts()->sync($data['accounts']);

        return Present::ok(Present::goal($goal->load('targetProgramme', 'loyaltyAccounts'), $travel->goalProgress($goal)), [], 201);
    }

    public function show(Request $request, string $travel_goal, TravelService $travel): JsonResponse
    {
        $goal = $this->owned($request->user()->travelGoals(), $travel_goal)->load('targetProgramme', 'loyaltyAccounts');

        return Present::ok(Present::goal($goal, $travel->goalProgress($goal)));
    }

    public function update(Request $request, string $travel_goal, TravelService $travel): JsonResponse
    {
        $goal = $this->owned($request->user()->travelGoals(), $travel_goal, 'update');
        $data = WebGoal::validated($request);
        $goal->update($data['goal']);
        $goal->loyaltyAccounts()->sync($data['accounts']);

        return Present::ok(Present::goal($goal->fresh(['targetProgramme', 'loyaltyAccounts']), $travel->goalProgress($goal->fresh())));
    }

    public function destroy(Request $request, string $travel_goal): JsonResponse
    {
        $this->owned($request->user()->travelGoals(), $travel_goal, 'delete')->delete();

        return Present::ok(['deleted' => true]);
    }
}
