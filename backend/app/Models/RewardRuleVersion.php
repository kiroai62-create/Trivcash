<?php

namespace App\Models;

use App\Domain\Rewards\ComparisonEngine;
use App\Domain\Rewards\RuleData;
use App\Domain\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Editable fields only. Workflow columns (status, reviewer, publisher, version)
 * are set explicitly by App\Services\Rules\RuleWorkflow, never mass-assigned.
 */
#[Fillable([
    'type', 'spending_category_id', 'merchant_id', 'earn_points', 'per_spend_paise', 'cashback_bps',
    'min_transaction_paise', 'cap_period', 'cap_points', 'cap_cashback_paise', 'payment_methods',
    'excluded_payment_methods', 'stacks_with_base', 'international_only', 'effective_from', 'effective_to',
    'source_url', 'last_verified_at', 'notes', 'change_summary',
])]
class RewardRuleVersion extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_IN_REVIEW = 'in_review';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_SUPERSEDED = 'superseded';

    public const STATUS_DISABLED = 'disabled';

    public const STATUS_REJECTED = 'rejected';

    /** Fields copied when a new version is created from an existing one. */
    public const CONTENT_FIELDS = [
        'type', 'spending_category_id', 'merchant_id', 'earn_points', 'per_spend_paise', 'cashback_bps',
        'min_transaction_paise', 'cap_period', 'cap_points', 'cap_cashback_paise', 'payment_methods',
        'excluded_payment_methods', 'stacks_with_base', 'international_only', 'effective_from', 'effective_to',
        'source_url', 'last_verified_at', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'payment_methods' => 'array',
            'excluded_payment_methods' => 'array',
            'stacks_with_base' => 'boolean',
            'international_only' => 'boolean',
            'effective_from' => 'date',
            'effective_to' => 'date',
            'last_verified_at' => 'datetime',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'published_at' => 'datetime',
            'disabled_at' => 'datetime',
            'earn_points' => 'integer',
            'per_spend_paise' => 'integer',
            'cashback_bps' => 'integer',
            'min_transaction_paise' => 'integer',
            'cap_points' => 'integer',
            'cap_cashback_paise' => 'integer',
        ];
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(RewardRule::class, 'reward_rule_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(SpendingCategory::class, 'spending_category_id');
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by_admin_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'reviewed_by_admin_id');
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'published_by_admin_id');
    }

    public function isEditable(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_REJECTED], true);
    }

    public function isStale(): bool
    {
        return $this->last_verified_at === null
            || $this->last_verified_at->diffInDays(now()) > (int) config('trivcash.rules.stale_warning_days');
    }

    public function isTooStale(): bool
    {
        return $this->last_verified_at === null
            || $this->last_verified_at->diffInDays(now()) > (int) config('trivcash.rules.stale_block_days');
    }

    public function toRuleData(): RuleData
    {
        return new RuleData(
            id: $this->reward_rule_id,
            versionId: $this->id,
            versionNumber: $this->version,
            type: $this->type,
            name: $this->rule?->name ?? 'Rule #'.$this->reward_rule_id,
            categoryId: $this->spending_category_id,
            merchantId: $this->merchant_id,
            earnPoints: (int) $this->earn_points,
            perSpendPaise: (int) $this->per_spend_paise,
            cashbackBps: (int) $this->cashback_bps,
            minTransactionPaise: (int) $this->min_transaction_paise,
            capPeriod: $this->cap_period,
            capPoints: $this->cap_points,
            capCashbackPaise: $this->cap_cashback_paise,
            paymentMethods: $this->payment_methods ?: null,
            excludedPaymentMethods: $this->excluded_payment_methods ?: null,
            stacksWithBase: (bool) $this->stacks_with_base,
            appliesInternationalOnly: (bool) $this->international_only,
            effectiveFrom: $this->effective_from?->toDateTimeImmutable(),
            effectiveTo: $this->effective_to?->endOfDay()->toDateTimeImmutable(),
            sourceUrl: $this->source_url,
            lastVerifiedAt: $this->last_verified_at?->toDateTimeImmutable(),
            notes: $this->notes,
        );
    }

    public function describe(): string
    {
        return match ($this->type) {
            'base_earn', 'accelerated_earn' => sprintf('%d pts per %s', $this->earn_points,
                Money::format((int) $this->per_spend_paise, false)),
            'cashback' => ComparisonEngine::bpsLabel((int) $this->cashback_bps).' cashback',
            'exclusion' => 'No rewards',
            default => $this->type,
        };
    }
}
