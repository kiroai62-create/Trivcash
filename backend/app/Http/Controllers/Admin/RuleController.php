<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Rewards\CapPeriod;
use App\Domain\Rewards\PaymentMethod;
use App\Domain\Rewards\RuleType;
use App\Domain\Support\Money;
use App\Http\Controllers\Controller;
use App\Models\CardProduct;
use App\Models\Merchant;
use App\Models\RewardRule;
use App\Models\RewardRuleVersion;
use App\Models\SpendingCategory;
use App\Services\Rules\RuleWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RuleController extends Controller
{
    public function __construct(private readonly RuleWorkflow $workflow) {}

    public function index(Request $request): View
    {
        $status = $request->query('status');
        $rules = RewardRule::with(['cardProduct.issuer', 'publishedVersion', 'latestVersion'])
            ->when($status, fn ($q) => $q->whereHas('versions', fn ($v) => $v->where('status', $status)))
            ->when($request->query('product'), fn ($q, $p) => $q->where('card_product_id', (int) $p))
            ->orderBy('card_product_id')->orderBy('name')->paginate(40)->withQueryString();

        return view('admin.rules.index', ['rules' => $rules, 'status' => $status, 'products' => CardProduct::orderBy('name')->get(['id', 'name'])]);
    }

    public function create(Request $request): View
    {
        return view('admin.rules.create', $this->formData() + ['version' => new RewardRuleVersion(['type' => 'base_earn', 'cap_period' => 'none']), 'productId' => $request->query('product')]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'card_product_id' => ['required', 'integer', 'exists:card_products,id'],
            'name' => ['required', 'string', 'max:160'],
        ]);
        $version = $this->workflow->createRule($request->user('admin'), CardProduct::findOrFail($request->integer('card_product_id')), $request->input('name'), $this->versionData($request));

        return redirect()->route('admin.rules.show', $version->reward_rule_id)->with('success', 'Draft version 1 created. Test it, then submit for review.');
    }

    public function show(RewardRule $rule): View
    {
        $rule->load(['cardProduct.issuer', 'versions' => fn ($q) => $q->orderByDesc('version'), 'versions.creator', 'versions.reviewer', 'versions.publisher', 'versions.category', 'versions.merchant']);

        return view('admin.rules.show', $this->formData() + ['rule' => $rule, 'test' => session('rule_test')]);
    }

    public function editVersion(RewardRuleVersion $version): View
    {
        abort_unless($version->isEditable(), 403, 'Only drafts can be edited.');

        return view('admin.rules.edit', $this->formData() + ['version' => $version->load('rule.cardProduct')]);
    }

    public function updateVersion(Request $request, RewardRuleVersion $version): RedirectResponse
    {
        $this->workflow->updateDraft($request->user('admin'), $version, $this->versionData($request));

        return redirect()->route('admin.rules.show', $version->reward_rule_id)->with('success', 'Draft saved.');
    }

    public function newDraft(Request $request, RewardRuleVersion $version): RedirectResponse
    {
        $draft = $this->workflow->createDraftFrom($request->user('admin'), $version, ['change_summary' => 'Based on version '.$version->version]);

        return redirect()->route('admin.rules.versions.edit', $draft)->with('success', 'New draft created from version '.$version->version.'.');
    }

    public function submit(Request $request, RewardRuleVersion $version): RedirectResponse
    {
        $this->workflow->submit($request->user('admin'), $version);

        return back()->with('success', 'Submitted for review. A different admin must publish it.');
    }

    public function publish(Request $request, RewardRuleVersion $version): RedirectResponse
    {
        $this->workflow->publish($request->user('admin'), $version);

        return back()->with('success', 'Version '.$version->version.' is now live in comparisons.');
    }

    public function reject(Request $request, RewardRuleVersion $version): RedirectResponse
    {
        $request->validate(['review_notes' => ['required', 'string', 'max:2000']]);
        $this->workflow->reject($request->user('admin'), $version, $request->input('review_notes'));

        return back()->with('success', 'Version rejected and returned to the author.');
    }

    public function disable(Request $request, RewardRuleVersion $version): RedirectResponse
    {
        $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $this->workflow->disable($request->user('admin'), $version, $request->input('reason'));

        return back()->with('warning', 'Version disabled. This rule no longer affects comparisons until another version is published.');
    }

    public function rollback(Request $request, RewardRuleVersion $version): RedirectResponse
    {
        $restored = $this->workflow->rollback($request->user('admin'), $version);

        return back()->with('success', 'Version '.$version->version.' restored as version '.$restored->version.'.');
    }

    public function test(Request $request, RewardRuleVersion $version): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'string', 'max:16'],
            'spending_category_id' => ['nullable', 'integer', 'exists:spending_categories,id'],
            'merchant_id' => ['nullable', 'integer', 'exists:merchants,id'],
            'payment_method' => ['required', 'in:'.implode(',', PaymentMethod::ALL)],
            'international' => ['nullable', 'boolean'],
        ]);
        $amount = Money::parseRupees($data['amount']);
        if (! $amount) {
            throw ValidationException::withMessages(['amount' => 'Enter an amount in rupees.']);
        }
        $result = $this->workflow->testCalculation($version, ['amount_paise' => $amount] + $data);

        return back()->with('rule_test', ['version' => $version->version, 'result' => $result->toArray()]);
    }

    private function versionData(Request $request): array
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(RuleType::ALL)],
            'spending_category_id' => ['nullable', 'integer', 'exists:spending_categories,id'],
            'merchant_id' => ['nullable', 'integer', 'exists:merchants,id'],
            'earn_points' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'per_spend' => ['nullable', 'string', 'max:16'],
            'cashback_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'min_transaction' => ['nullable', 'string', 'max:16'],
            'cap_period' => ['required', Rule::in(CapPeriod::ALL)],
            'cap_points' => ['nullable', 'integer', 'min:1'],
            'cap_cashback' => ['nullable', 'string', 'max:16'],
            'payment_methods' => ['nullable', 'array'],
            'payment_methods.*' => [Rule::in(PaymentMethod::ALL)],
            'excluded_payment_methods' => ['nullable', 'array'],
            'excluded_payment_methods.*' => [Rule::in(PaymentMethod::ALL)],
            'stacks_with_base' => ['nullable', 'boolean'],
            'international_only' => ['nullable', 'boolean'],
            'effective_from' => ['nullable', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'source_url' => ['nullable', 'url:https', 'max:500'],
            'last_verified_at' => ['nullable', 'date', 'before_or_equal:now'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'change_summary' => ['nullable', 'string', 'max:255'],
        ]);

        $money = function (?string $v, string $field) {
            if ($v === null || $v === '') {
                return null;
            }
            $p = Money::parseRupees($v);
            if ($p === null) {
                throw ValidationException::withMessages([$field => 'Enter an amount in rupees.']);
            }

            return $p;
        };

        return [
            'type' => $data['type'],
            'spending_category_id' => $data['spending_category_id'] ?? null,
            'merchant_id' => $data['merchant_id'] ?? null,
            'earn_points' => (int) ($data['earn_points'] ?? 0),
            'per_spend_paise' => $money($data['per_spend'] ?? null, 'per_spend') ?? 0,
            'cashback_bps' => isset($data['cashback_percent']) ? (int) round(((float) $data['cashback_percent']) * 100) : 0,
            'min_transaction_paise' => $money($data['min_transaction'] ?? null, 'min_transaction') ?? 0,
            'cap_period' => $data['cap_period'],
            'cap_points' => $data['cap_points'] ?? null,
            'cap_cashback_paise' => $money($data['cap_cashback'] ?? null, 'cap_cashback'),
            'payment_methods' => $data['payment_methods'] ?? null ?: null,
            'excluded_payment_methods' => $data['excluded_payment_methods'] ?? null ?: null,
            'stacks_with_base' => $request->boolean('stacks_with_base'),
            'international_only' => $request->boolean('international_only'),
            'effective_from' => $data['effective_from'] ?? null,
            'effective_to' => $data['effective_to'] ?? null,
            'source_url' => $data['source_url'] ?? null,
            'last_verified_at' => $data['last_verified_at'] ?? null,
            'notes' => $data['notes'] ?? null,
            'change_summary' => $data['change_summary'] ?? null,
        ];
    }

    private function formData(): array
    {
        return [
            'products' => CardProduct::with('issuer:id,name')->orderBy('name')->get(['id', 'name', 'issuer_id']),
            'categories' => SpendingCategory::orderBy('name')->get(['id', 'name']),
            'merchants' => Merchant::orderBy('name')->limit(2000)->get(['id', 'name']),
            'methods' => PaymentMethod::ALL,
            'capPeriods' => CapPeriod::ALL,
            'types' => ['base_earn' => 'Base earn rate', 'accelerated_earn' => 'Category/merchant earn rate (replaces base)', 'cashback' => 'Cashback', 'exclusion' => 'Exclusion (no rewards)'],
        ];
    }
}
