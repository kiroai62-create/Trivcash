<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\RewardProgramme;
use App\Services\Audit\AuditLogger;
use App\Services\Rewards\LoyaltyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RewardController extends Controller
{
    public function index(Request $request): View
    {
        $accounts = $request->user()->loyaltyAccounts()->with(['programme', 'userCard.cardProduct'])->get()
            ->groupBy(fn ($a) => $a->programme->type);

        return view('app.rewards.index', ['groups' => $accounts]);
    }

    public function create(Request $request): View
    {
        return view('app.rewards.form', $this->formData($request) + ['account' => null]);
    }

    public function store(Request $request, LoyaltyService $loyalty, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->loyaltyAccounts()->count() >= config('trivcash.limits.max_loyalty_accounts_per_user'), 422, 'Limit reached.');
        $account = $loyalty->save($user, $this->validated($request));
        $audit->log('wallet.balance_added', $account, ['programme_id' => $account->reward_programme_id], $user);

        return redirect()->route('app.rewards.show', $account)->with('success', 'Balance saved. It is marked as entered by you.');
    }

    public function show(Request $request, string $account): View
    {
        $account = $this->owned($request->user()->loyaltyAccounts(), $account);
        $account->load(['programme.transfersOut' => fn ($q) => $q->where('status', 'active')->with('toProgramme'), 'userCard.cardProduct',
            'entries' => fn ($q) => $q->latest('recorded_on')->latest('id')->limit(50)]);

        return view('app.rewards.show', ['account' => $account]);
    }

    public function edit(Request $request, string $account): View
    {
        $account = $this->owned($request->user()->loyaltyAccounts(), $account, 'update');

        return view('app.rewards.form', $this->formData($request) + ['account' => $account]);
    }

    public function update(Request $request, string $account, LoyaltyService $loyalty): RedirectResponse
    {
        $account = $this->owned($request->user()->loyaltyAccounts(), $account, 'update');
        $loyalty->save($request->user(), $this->validated($request), $account);

        return redirect()->route('app.rewards.show', $account)->with('success', 'Balance updated.');
    }

    public function destroy(Request $request, string $account, AuditLogger $audit): RedirectResponse
    {
        $account = $this->owned($request->user()->loyaltyAccounts(), $account, 'delete');
        $account->delete();
        $audit->log('wallet.balance_removed', $account, [], $request->user());

        return redirect()->route('app.rewards.index')->with('success', 'Balance and its history were deleted.');
    }

    private function validated(Request $request): array
    {
        $max = config('trivcash.limits.max_points');

        return $request->validate([
            'reward_programme_id' => ['required', 'integer', Rule::exists('reward_programmes', 'id')->where('is_active', true)],
            'user_card_id' => ['nullable', 'integer', Rule::exists('user_cards', 'id')->where('user_id', $request->user()->id)],
            'label' => ['nullable', 'string', 'max:80'],
            'balance_points' => ['nullable', 'integer', 'min:0', 'max:'.$max],
            'balance_as_of' => ['nullable', 'date', 'before_or_equal:today', 'after:2000-01-01'],
            'expiring_points' => ['nullable', 'integer', 'min:0', 'max:'.$max],
            'expiry_date' => ['nullable', 'date', 'after:2000-01-01'],
            'expiry_reminder' => ['nullable', 'boolean'],
            'note' => ['nullable', 'string', 'max:255'],
        ]) + ['expiry_reminder' => $request->boolean('expiry_reminder')];
    }

    private function formData(Request $request): array
    {
        return [
            'programmes' => RewardProgramme::where('is_active', true)->orderBy('type')->orderBy('name')->get()->groupBy('type'),
            'cards' => $request->user()->cards()->with('cardProduct:id,name')->get(),
        ];
    }
}
