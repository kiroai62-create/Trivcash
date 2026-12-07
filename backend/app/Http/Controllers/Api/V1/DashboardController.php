<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Offer;
use App\Services\Billing\EntitlementService;
use App\Services\Travel\TravelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function show(Request $request, TravelService $travel, EntitlementService $entitlements): JsonResponse
    {
        $user = $request->user();
        $cards = $user->cards()->with('cardProduct.issuer', 'cardProduct.network', 'cardProduct.programme', 'cardProduct.tags')->get();
        $accounts = $user->loyaltyAccounts()->with('programme')->get();
        $productIds = $cards->pluck('card_product_id');

        return Present::ok([
            'user' => Present::user($user),
            'plan' => $entitlements->planFor($user)?->only(['code', 'name']),
            'cards' => $cards->map(fn ($c) => Present::userCard($c)),
            'balances' => $accounts->map(fn ($a) => Present::account($a)),
            'goals' => $user->travelGoals()->where('status', 'active')->with('targetProgramme')->limit(5)->get()->map(fn ($g) => Present::goal($g, $travel->goalProgress($g))),
            'reminders' => $user->reminders()->whereNull('sent_at')->whereDate('remind_on', '<=', now()->addDays(60))->orderBy('remind_on')->limit(10)->get(['title', 'remind_on', 'type']),
            'recent_comparisons' => $user->comparisons()->latest()->limit(5)->get(['id', 'amount_paise', 'decision', 'payment_method', 'created_at']),
            'offers' => $productIds->isEmpty() ? [] : Offer::live()->whereHas('cardProducts', fn ($q) => $q->whereIn('card_products.id', $productIds))->with('merchant')->limit(5)->get()->map(fn ($o) => Present::offer($o)),
            'alerts' => [
                'expiring' => $accounts->filter(fn ($a) => $a->expiry_date && $a->expiry_date->isFuture() && $a->expiry_date->diffInDays(now()) <= 45)->map(fn ($a) => ['account_id' => $a->id, 'expiry_date' => $a->expiry_date->toDateString(), 'points' => $a->expiring_points])->values(),
                'stale_balances' => $accounts->filter(fn ($a) => $a->freshnessLabel() === 'stale')->pluck('id')->values(),
            ],
        ]);
    }
}
