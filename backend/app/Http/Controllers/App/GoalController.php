<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\RewardProgramme;
use App\Models\TravelGoal;
use App\Models\UserReminder;
use App\Services\Billing\EntitlementService;
use App\Services\Travel\TravelService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GoalController extends Controller
{
    public function index(Request $request, TravelService $travel): View
    {
        $goals = $request->user()->travelGoals()->with('targetProgramme')->orderByRaw("status = 'active' desc")->latest()->get()
            ->map(fn ($g) => ['goal' => $g, 'progress' => $travel->goalProgress($g)]);

        return view('app.goals.index', ['goals' => $goals]);
    }

    public function create(Request $request): View
    {
        return view('app.goals.form', $this->formData($request) + ['goal' => null]);
    }

    public function store(Request $request, EntitlementService $entitlements): RedirectResponse
    {
        $user = $request->user();
        $entitlements->ensureWithinLimit($user, 'goals.max', $user->travelGoals()->where('status', 'active')->count());
        $data = self::validated($request);
        $goal = $user->travelGoals()->create($data['goal']);
        $goal->loyaltyAccounts()->sync($data['accounts']);
        $this->syncReminder($goal);

        return redirect()->route('app.goals.show', $goal)->with('success', 'Travel goal created.');
    }

    public function show(Request $request, string $goal, TravelService $travel): View
    {
        $goal = $this->owned($request->user()->travelGoals(), $goal);

        return view('app.goals.show', ['goal' => $goal, 'progress' => $travel->goalProgress($goal)]);
    }

    public function edit(Request $request, string $goal): View
    {
        $goal = $this->owned($request->user()->travelGoals(), $goal, 'update');

        return view('app.goals.form', $this->formData($request) + ['goal' => $goal->load('loyaltyAccounts')]);
    }

    public function update(Request $request, string $goal): RedirectResponse
    {
        $goal = $this->owned($request->user()->travelGoals(), $goal, 'update');
        $data = self::validated($request);
        $goal->update($data['goal']);
        $goal->loyaltyAccounts()->sync($data['accounts']);
        $this->syncReminder($goal);

        return redirect()->route('app.goals.show', $goal)->with('success', 'Travel goal updated.');
    }

    public function destroy(Request $request, string $goal): RedirectResponse
    {
        $goal = $this->owned($request->user()->travelGoals(), $goal, 'delete');
        UserReminder::where('remindable_type', TravelGoal::class)->where('remindable_id', $goal->id)->delete();
        $goal->delete();

        return redirect()->route('app.goals.index')->with('success', 'Travel goal deleted.');
    }

    /** @return array{goal: array, accounts: list<int>} */
    public static function validated(Request $request): array
    {
        $userId = $request->user()->id;
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'destination' => ['nullable', 'string', 'max:120'],
            'target_date' => ['nullable', 'date', 'after:today'],
            'target_programme_id' => ['required', 'integer', Rule::exists('reward_programmes', 'id')->where('is_active', true)],
            'target_points' => ['required', 'integer', 'min:1', 'max:'.config('trivcash.limits.max_points')],
            'notes' => ['nullable', 'string', 'max:1000'],
            'reminder_enabled' => ['nullable', 'boolean'],
            'status' => ['nullable', 'in:active,achieved,archived'],
            'loyalty_account_ids' => ['nullable', 'array', 'max:20'],
            'loyalty_account_ids.*' => ['integer', Rule::exists('loyalty_accounts', 'id')->where('user_id', $userId)],
        ]);

        return [
            'goal' => collect($data)->except('loyalty_account_ids')->all() + ['reminder_enabled' => $request->boolean('reminder_enabled'), 'status' => $data['status'] ?? 'active'],
            'accounts' => array_map('intval', $data['loyalty_account_ids'] ?? []),
        ];
    }

    private function syncReminder(TravelGoal $goal): void
    {
        UserReminder::where('remindable_type', TravelGoal::class)->where('remindable_id', $goal->id)->whereNull('sent_at')->delete();
        if ($goal->reminder_enabled && $goal->target_date && $goal->status === 'active') {
            $on = $goal->target_date->copy()->subDays(30);
            $r = new UserReminder(['type' => 'goal_date', 'remindable_type' => TravelGoal::class, 'remindable_id' => $goal->id,
                'title' => "Travel goal \"{$goal->title}\" is 30 days away", 'remind_on' => $on->isPast() ? now()->toDateString() : $on->toDateString()]);
            $r->user_id = $goal->user_id;
            $r->save();
        }
    }

    private function formData(Request $request): array
    {
        return [
            'programmes' => RewardProgramme::where('is_active', true)->orderBy('type')->orderBy('name')->get()->groupBy('type'),
            'accounts' => $request->user()->loyaltyAccounts()->with('programme')->get(),
        ];
    }
}
