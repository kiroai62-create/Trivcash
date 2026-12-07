<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Rewards\LoyaltyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LoyaltyAccountController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return Present::ok($request->user()->loyaltyAccounts()->with('programme')->get()->map(fn ($a) => Present::account($a)));
    }

    public function store(Request $request, LoyaltyService $loyalty): JsonResponse
    {
        abort_if($request->user()->loyaltyAccounts()->count() >= config('trivcash.limits.max_loyalty_accounts_per_user'), 422, 'Limit reached.');
        $account = $loyalty->save($request->user(), $this->validated($request));

        return Present::ok(Present::account($account->load('programme')), [], 201);
    }

    public function show(Request $request, string $loyalty_account): JsonResponse
    {
        return Present::ok(Present::account($this->owned($request->user()->loyaltyAccounts(), $loyalty_account)->load('programme')));
    }

    public function update(Request $request, string $loyalty_account, LoyaltyService $loyalty): JsonResponse
    {
        $account = $this->owned($request->user()->loyaltyAccounts(), $loyalty_account, 'update');
        $loyalty->save($request->user(), $this->validated($request), $account);

        return Present::ok(Present::account($account->fresh('programme')));
    }

    public function destroy(Request $request, string $loyalty_account): JsonResponse
    {
        $this->owned($request->user()->loyaltyAccounts(), $loyalty_account, 'delete')->delete();

        return Present::ok(['deleted' => true]);
    }

    public function history(Request $request, string $id): JsonResponse
    {
        $account = $this->owned($request->user()->loyaltyAccounts(), $id);

        return Present::ok($account->entries()->latest('recorded_on')->latest('id')->limit(100)->get(['balance_after', 'delta', 'source', 'note', 'recorded_on']));
    }

    private function validated(Request $request): array
    {
        $max = config('trivcash.limits.max_points');

        return $request->validate([
            'reward_programme_id' => ['required', 'integer', Rule::exists('reward_programmes', 'id')->where('is_active', true)],
            'user_card_id' => ['nullable', 'integer', Rule::exists('user_cards', 'id')->where('user_id', $request->user()->id)],
            'label' => ['nullable', 'string', 'max:80'],
            'balance_points' => ['nullable', 'integer', 'min:0', 'max:'.$max],
            'balance_as_of' => ['nullable', 'date', 'before_or_equal:today'],
            'expiring_points' => ['nullable', 'integer', 'min:0', 'max:'.$max],
            'expiry_date' => ['nullable', 'date'],
            'expiry_reminder' => ['nullable', 'boolean'],
            'note' => ['nullable', 'string', 'max:255'],
        ]) + ['expiry_reminder' => $request->boolean('expiry_reminder')];
    }
}
