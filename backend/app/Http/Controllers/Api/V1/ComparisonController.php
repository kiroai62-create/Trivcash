<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\App\CompareController as WebCompare;
use App\Http\Controllers\Controller;
use App\Services\Billing\EntitlementService;
use App\Services\Rewards\ComparisonService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Uses exactly the same validation and engine as the web app. */
class ComparisonController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $p = $request->user()->comparisons()->latest()->paginate(Present::perPage(), ['id', 'amount_paise', 'payment_method', 'decision', 'best_card_product_id', 'created_at']);

        return Present::page($p, fn ($c) => $c->only(['id', 'amount_paise', 'payment_method', 'decision', 'best_card_product_id']) + ['created_at' => Present::date($c->created_at)]);
    }

    public function store(Request $request, ComparisonService $service, EntitlementService $entitlements): JsonResponse
    {
        $user = $request->user();
        $data = WebCompare::validateInput($request);
        $entitlements->ensureWithinLimit($user, 'comparisons.daily', $user->comparisons()->where('created_at', '>=', now()->startOfDay())->count());
        $result = $service->compareForUser($user, $data['input'], $data['user_card_ids'], $data['cap_usage'], $data['include_user_offers'] && $entitlements->enabled($user, 'user_offers'));
        $comparison = $service->store($user, $result);

        return Present::ok(['id' => $comparison->id] + $result->toArray(), [], 201);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $c = $this->owned($request->user()->comparisons(), $id);

        return Present::ok(['id' => $c->id] + $c->result);
    }
}
