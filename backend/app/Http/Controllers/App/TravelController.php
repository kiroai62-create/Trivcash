<?php

namespace App\Http\Controllers\App;

use App\Domain\Support\Money;
use App\Http\Controllers\Controller;
use App\Models\RewardProgramme;
use App\Models\TransferRule;
use App\Services\Billing\EntitlementService;
use App\Services\Travel\TravelService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TravelController extends Controller
{
    public function index(Request $request): View
    {
        return view('app.travel.index', [
            'programmes' => RewardProgramme::where('is_active', true)->whereIn('type', ['airline', 'hotel'])->orderBy('name')->get(),
            'transfers' => TransferRule::active()->with('fromProgramme', 'toProgramme')->get()->sortBy(fn ($t) => $t->fromProgramme->name),
            'recent' => $request->user()->travelCalculations()->with('targetProgramme')->latest()->limit(10)->get(),
            'liveConnected' => false,
        ]);
    }

    public function store(Request $request, TravelService $travel, EntitlementService $entitlements): RedirectResponse
    {
        $user = $request->user();
        $entitlements->ensureWithinLimit($user, 'travel.calculations.daily', $user->travelCalculations()->where('created_at', '>=', now()->startOfDay())->count());
        $input = self::validateInput($request);
        $out = $travel->calculate($user, $input);

        return redirect()->route('app.travel.show', $out['calculation']);
    }

    public function show(Request $request, string $calculation): View
    {
        $calc = $this->owned($request->user()->travelCalculations(), $calculation);

        return view('app.travel.show', ['calc' => $calc, 'result' => $calc->result]);
    }

    /** Shared by web and API. Converts rupee strings to paise. */
    public static function validateInput(Request $request): array
    {
        $max = config('trivcash.limits.max_points');
        $data = $request->validate([
            'kind' => ['nullable', 'in:flight,hotel'],
            'origin' => ['nullable', 'string', 'max:80'],
            'destination' => ['nullable', 'string', 'max:80'],
            'trip_type' => ['nullable', 'in:one_way,return'],
            'depart_on' => ['nullable', 'date', 'after_or_equal:today'],
            'return_on' => ['nullable', 'date', 'after_or_equal:depart_on'],
            'travellers' => ['required', 'integer', 'between:1,9'],
            'cabin' => ['nullable', 'in:economy,premium_economy,business,first'],
            'cash_price' => ['required_without:cash_price_paise', 'nullable', 'string', 'max:16'],
            'cash_price_paise' => ['required_without:cash_price', 'nullable', 'integer', 'min:1'],
            'points_required' => ['required', 'integer', 'min:1', 'max:'.$max],
            'taxes' => ['nullable', 'string', 'max:16'],
            'taxes_paise' => ['nullable', 'integer', 'min:0'],
            'target_programme_id' => ['nullable', 'integer', 'exists:reward_programmes,id'],
            'target_balance' => ['nullable', 'integer', 'min:0', 'max:'.$max],
            'transfer_rule_id' => ['nullable', 'integer'],
            'source_balance' => ['nullable', 'integer', 'min:0', 'max:'.$max],
            'use_saved_balances' => ['nullable', 'boolean'],
            'cash_rewards' => ['nullable', 'string', 'max:16'],
            'cash_rewards_paise' => ['nullable', 'integer', 'min:0'],
            'target_point_value_paise' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'source_point_value_paise' => ['nullable', 'numeric', 'min:0', 'max:10000'],
        ]);

        $money = function (string $field) use ($data) {
            if (isset($data[$field.'_paise'])) {
                return (int) $data[$field.'_paise'];
            }
            $raw = $data[$field] ?? null;
            if ($raw === null || $raw === '') {
                return null;
            }
            $p = Money::parseRupees($raw);
            if ($p === null) {
                throw ValidationException::withMessages([$field => 'Enter an amount in rupees, for example 18500 or 18500.50.']);
            }

            return $p;
        };

        $cash = $money('cash_price');
        if (! $cash) {
            throw ValidationException::withMessages(['cash_price' => 'Enter the cash price.']);
        }
        if (($data['trip_type'] ?? null) === 'return' && empty($data['return_on']) && ! empty($data['depart_on'])) {
            throw ValidationException::withMessages(['return_on' => 'Add a return date for a return trip.']);
        }

        return array_merge($data, [
            'cash_price_paise' => $cash,
            'taxes_paise' => $money('taxes') ?? 0,
            'cash_rewards_paise' => $money('cash_rewards'),
            'use_saved_balances' => (bool) ($data['use_saved_balances'] ?? false),
        ]);
    }
}
