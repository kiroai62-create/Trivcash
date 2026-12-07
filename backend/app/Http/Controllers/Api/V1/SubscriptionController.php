<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Billing\EntitlementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Read-only on mobile. In-app purchase is not offered until Google Play Billing /
 * StoreKit are integrated and reviewed (see docs/app-store.md).
 */
class SubscriptionController extends Controller
{
    public function show(Request $request, EntitlementService $entitlements): JsonResponse
    {
        $user = $request->user();
        $sub = $user->activeSubscription();

        return Present::ok([
            'plan' => $entitlements->planFor($user)?->only(['code', 'name', 'interval']),
            'subscription' => $sub ? ['status' => $sub->status, 'current_period_end' => Present::date($sub->current_period_end), 'cancel_at_period_end' => $sub->cancel_at_period_end] : null,
            'entitlements' => $entitlements->summary($user),
            'purchase_available_in_app' => false,
        ]);
    }
}
