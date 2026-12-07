<?php

namespace App\Http\Controllers\Public;

use App\Domain\Rewards\PaymentMethod;
use App\Domain\Support\Money;
use App\Http\Controllers\Controller;
use App\Models\Merchant;
use App\Models\SpendingCategory;
use App\Services\Rewards\ComparisonService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Public rewards calculator: compares published cards for a purchase. Nothing is stored. */
class CalculatorController extends Controller
{
    public function show(ComparisonService $service): View
    {
        return view('public.calculator', $this->formData($service) + ['result' => null]);
    }

    public function calculate(Request $request, ComparisonService $service): View
    {
        $data = $request->validate([
            'amount' => ['required', 'string', 'max:16'],
            'spending_category_id' => ['nullable', 'integer', 'exists:spending_categories,id'],
            'merchant_id' => ['nullable', 'integer', 'exists:merchants,id'],
            'payment_method' => ['required', 'in:'.implode(',', PaymentMethod::ALL)],
            'international' => ['nullable', 'boolean'],
            'card_ids' => ['required', 'array', 'min:1', 'max:6'],
            'card_ids.*' => ['integer', 'distinct'],
        ], ['card_ids.required' => 'Choose at least one card to compare.']);

        $amount = Money::parseRupees($data['amount']);
        if ($amount === null || $amount <= 0 || $amount > config('trivcash.limits.max_purchase_paise')) {
            throw ValidationException::withMessages(['amount' => 'Enter an amount in rupees, for example 2499 or 2499.50.']);
        }

        $result = $service->compareProducts([
            'amount_paise' => $amount,
            'spending_category_id' => $data['spending_category_id'] ?? null,
            'merchant_id' => $data['merchant_id'] ?? null,
            'payment_method' => $data['payment_method'],
            'international' => (bool) ($data['international'] ?? false),
        ], $data['card_ids']);

        $request->flash();

        return view('public.calculator', $this->formData($service) + ['result' => $result->toArray()]);
    }

    private function formData(ComparisonService $service): array
    {
        return [
            'products' => $service->selectableProducts(),
            'categories' => SpendingCategory::where('is_active', true)->orderBy('sort')->orderBy('name')->get(['id', 'name']),
            'merchants' => Merchant::where('is_active', true)->orderBy('name')->limit(500)->get(['id', 'name']),
            'methods' => PaymentMethod::ALL,
        ];
    }
}
