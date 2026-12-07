<?php

namespace App\Http\Controllers\App;

use App\Domain\Rewards\PaymentMethod;
use App\Domain\Support\Money;
use App\Http\Controllers\Controller;
use App\Models\Merchant;
use App\Models\SpendingCategory;
use App\Services\Billing\EntitlementService;
use App\Services\Rewards\ComparisonService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CompareController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('app.compare.index', [
            'cards' => $user->cards()->with('cardProduct.issuer', 'cardProduct.rules.publishedVersion')->get(),
            'categories' => SpendingCategory::where('is_active', true)->orderBy('sort')->orderBy('name')->get(['id', 'name']),
            'merchants' => Merchant::where('is_active', true)->orderBy('name')->limit(500)->get(['id', 'name']),
            'methods' => PaymentMethod::ALL,
            'userOffers' => $user->userOffers()->with('merchant')->latest()->get(),
        ]);
    }

    public function store(Request $request, ComparisonService $service, EntitlementService $entitlements): RedirectResponse
    {
        $user = $request->user();
        $data = self::validateInput($request);
        $entitlements->ensureWithinLimit($user, 'comparisons.daily', $user->comparisons()->where('created_at', '>=', now()->startOfDay())->count());

        $result = $service->compareForUser($user, $data['input'], $data['user_card_ids'], $data['cap_usage'],
            $data['include_user_offers'] && $entitlements->enabled($user, 'user_offers'));
        $comparison = $service->store($user, $result);

        return redirect()->route('app.compare.show', $comparison);
    }

    public function history(Request $request): View
    {
        return view('app.compare.history', [
            'comparisons' => $request->user()->comparisons()->with('bestCard', 'category', 'merchant')->latest()->paginate(20),
        ]);
    }

    public function show(Request $request, string $comparison): View
    {
        $comparison = $this->owned($request->user()->comparisons(), $comparison);

        return view('app.compare.show', ['comparison' => $comparison, 'result' => $comparison->result]);
    }

    /** Shared with the API controller so both clients validate identically. */
    public static function validateInput(Request $request): array
    {
        $user = $request->user();
        $data = $request->validate([
            'amount' => ['required_without:amount_paise', 'nullable', 'string', 'max:16'],
            'amount_paise' => ['required_without:amount', 'nullable', 'integer', 'min:1', 'max:'.config('trivcash.limits.max_purchase_paise')],
            'spending_category_id' => ['nullable', 'integer', 'exists:spending_categories,id'],
            'merchant_id' => ['nullable', 'integer', 'exists:merchants,id'],
            'payment_method' => ['required', 'in:'.implode(',', PaymentMethod::ALL)],
            'international' => ['nullable', 'boolean'],
            'date' => ['nullable', 'date_format:Y-m-d', 'after:2020-01-01', 'before:+1 year'],
            'user_card_ids' => ['required', 'array', 'min:1', 'max:'.config('trivcash.limits.max_cards_per_user')],
            'user_card_ids.*' => ['integer', 'distinct'],
            'cap_usage' => ['nullable', 'array'],
            'cap_usage.*.points_used' => ['nullable', 'integer', 'min:0', 'max:'.config('trivcash.limits.max_points')],
            'cap_usage.*.cashback_used' => ['nullable', 'string', 'max:16'],
            'cap_usage.*.cashback_used_paise' => ['nullable', 'integer', 'min:0'],
            'include_user_offers' => ['nullable', 'boolean'],
        ], ['user_card_ids.required' => 'Choose at least one of your cards to compare.']);

        $amount = $data['amount_paise'] ?? Money::parseRupees($data['amount'] ?? null);
        if ($amount === null || $amount <= 0 || $amount > config('trivcash.limits.max_purchase_paise')) {
            throw ValidationException::withMessages(['amount' => 'Enter an amount in rupees, for example 2499 or 2499.50.']);
        }

        // Every selected card must belong to the user. Foreign IDs fail validation instead of being silently ignored.
        $owned = $user->cards()->whereIn('id', $data['user_card_ids'])->pluck('id')->all();
        if (count($owned) !== count($data['user_card_ids'])) {
            throw ValidationException::withMessages(['user_card_ids' => 'One or more selected cards are not in your wallet.']);
        }

        $capUsage = [];
        foreach ($data['cap_usage'] ?? [] as $cardId => $usage) {
            if (! in_array((int) $cardId, $owned, true)) {
                continue;
            }
            $cashback = $usage['cashback_used_paise'] ?? (isset($usage['cashback_used']) && $usage['cashback_used'] !== '' ? Money::parseRupees($usage['cashback_used']) : null);
            $points = $usage['points_used'] ?? null;
            if ($points !== null || $cashback !== null) {
                $capUsage[(int) $cardId] = ['points_used' => $points === null ? null : (int) $points, 'cashback_used_paise' => $cashback];
            }
        }

        return [
            'input' => [
                'amount_paise' => $amount,
                'spending_category_id' => $data['spending_category_id'] ?? null,
                'merchant_id' => $data['merchant_id'] ?? null,
                'payment_method' => $data['payment_method'],
                'international' => (bool) ($data['international'] ?? false),
                'date' => $data['date'] ?? null,
            ],
            'user_card_ids' => array_map('intval', $owned),
            'cap_usage' => $capUsage,
            'include_user_offers' => (bool) ($data['include_user_offers'] ?? true),
        ];
    }
}
