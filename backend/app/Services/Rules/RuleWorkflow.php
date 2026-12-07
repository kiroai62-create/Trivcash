<?php

namespace App\Services\Rules;

use App\Domain\Rewards\CardCandidate;
use App\Domain\Rewards\ComparisonResult;
use App\Domain\Rewards\ProgrammeData;
use App\Domain\Rewards\PurchaseContext;
use App\Models\Admin;
use App\Models\CardProduct;
use App\Models\RewardRule;
use App\Models\RewardRuleVersion;
use App\Services\Audit\AuditLogger;
use App\Services\Rewards\ComparisonService;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Draft → in review → published → superseded/disabled, with rollback.
 * Every transition is audited. Publishing requires a different admin from
 * the author unless TRIVCASH_RULES_ALLOW_SELF_REVIEW is enabled.
 */
class RuleWorkflow
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly ComparisonService $comparisons,
    ) {}

    public function createRule(Admin $admin, CardProduct $product, string $name, array $attributes): RewardRuleVersion
    {
        return DB::transaction(function () use ($admin, $product, $name, $attributes) {
            $rule = new RewardRule(['card_product_id' => $product->id, 'name' => $name]);
            $rule->created_by_admin_id = $admin->id;
            $rule->save();

            $version = $this->newVersion($rule, $admin, $attributes, 1);
            $this->audit->log('rule.created', $version, ['rule' => $name, 'card_product_id' => $product->id], $admin);

            return $version;
        });
    }

    public function createDraftFrom(Admin $admin, RewardRuleVersion $source, array $overrides = []): RewardRuleVersion
    {
        return DB::transaction(function () use ($admin, $source, $overrides) {
            $rule = RewardRule::lockForUpdate()->findOrFail($source->reward_rule_id);
            $attrs = array_merge($source->only(RewardRuleVersion::CONTENT_FIELDS), $overrides);
            $version = $this->newVersion($rule, $admin, $attrs, $this->nextNumber($rule));
            $this->audit->log('rule.draft_created', $version, ['from_version' => $source->version], $admin);

            return $version;
        });
    }

    public function updateDraft(Admin $admin, RewardRuleVersion $version, array $attributes): RewardRuleVersion
    {
        if (! $version->isEditable()) {
            throw ValidationException::withMessages(['status' => 'Only draft or rejected versions can be edited. Create a new draft instead.']);
        }
        $version->fill($attributes);
        $version->status = RewardRuleVersion::STATUS_DRAFT;
        $version->save();
        $this->audit->log('rule.draft_updated', $version, ['changed' => array_keys($version->getChanges())], $admin);

        return $version;
    }

    public function submit(Admin $admin, RewardRuleVersion $version): RewardRuleVersion
    {
        if (! $version->isEditable()) {
            throw ValidationException::withMessages(['status' => 'This version is not a draft.']);
        }
        $this->assertPublishable($version);
        $version->status = RewardRuleVersion::STATUS_IN_REVIEW;
        $version->submitted_at = now();
        $version->save();
        $this->audit->log('rule.submitted', $version, [], $admin);

        return $version;
    }

    public function reject(Admin $admin, RewardRuleVersion $version, string $notes): RewardRuleVersion
    {
        if ($version->status !== RewardRuleVersion::STATUS_IN_REVIEW) {
            throw ValidationException::withMessages(['status' => 'Only versions in review can be rejected.']);
        }
        $version->status = RewardRuleVersion::STATUS_REJECTED;
        $version->reviewed_by_admin_id = $admin->id;
        $version->reviewed_at = now();
        $version->review_notes = $notes;
        $version->save();
        $this->audit->log('rule.rejected', $version, ['notes' => $notes], $admin);

        return $version;
    }

    public function publish(Admin $admin, RewardRuleVersion $version): RewardRuleVersion
    {
        if ($version->status !== RewardRuleVersion::STATUS_IN_REVIEW) {
            throw ValidationException::withMessages(['status' => 'Only versions in review can be published.']);
        }
        if (! config('trivcash.rules.allow_self_review') && $version->created_by_admin_id === $admin->id) {
            throw ValidationException::withMessages(['status' => 'A different admin must review and publish this version.']);
        }
        $this->assertPublishable($version);

        return DB::transaction(function () use ($admin, $version) {
            $this->supersedeCurrent($version->reward_rule_id, $version->id);
            $version->status = RewardRuleVersion::STATUS_PUBLISHED;
            $version->reviewed_by_admin_id = $admin->id;
            $version->reviewed_at = now();
            $version->published_by_admin_id = $admin->id;
            $version->published_at = now();
            $version->save();
            $this->audit->log('rule.published', $version, ['version' => $version->version], $admin);

            return $version;
        });
    }

    public function disable(Admin $admin, RewardRuleVersion $version, string $reason): RewardRuleVersion
    {
        if ($version->status !== RewardRuleVersion::STATUS_PUBLISHED) {
            throw ValidationException::withMessages(['status' => 'Only the published version can be disabled.']);
        }
        $version->status = RewardRuleVersion::STATUS_DISABLED;
        $version->disabled_by_admin_id = $admin->id;
        $version->disabled_at = now();
        $version->review_notes = trim(($version->review_notes ? $version->review_notes."\n" : '').'Disabled: '.$reason);
        $version->save();
        $this->audit->log('rule.disabled', $version, ['reason' => $reason], $admin);

        return $version;
    }

    /** Restore an earlier version as a new published version. */
    public function rollback(Admin $admin, RewardRuleVersion $target): RewardRuleVersion
    {
        if (! in_array($target->status, [RewardRuleVersion::STATUS_SUPERSEDED, RewardRuleVersion::STATUS_DISABLED], true)) {
            throw ValidationException::withMessages(['status' => 'Only superseded or disabled versions can be restored.']);
        }

        return DB::transaction(function () use ($admin, $target) {
            $rule = RewardRule::lockForUpdate()->findOrFail($target->reward_rule_id);
            $this->supersedeCurrent($rule->id, null);
            $version = new RewardRuleVersion($target->only(RewardRuleVersion::CONTENT_FIELDS));
            $version->reward_rule_id = $rule->id;
            $version->version = $this->nextNumber($rule);
            $version->status = RewardRuleVersion::STATUS_PUBLISHED;
            $version->change_summary = "Restored from version {$target->version}";
            $version->restored_from_version_id = $target->id;
            $version->created_by_admin_id = $admin->id;
            $version->reviewed_by_admin_id = $admin->id;
            $version->reviewed_at = now();
            $version->published_by_admin_id = $admin->id;
            $version->published_at = now();
            $version->save();
            $this->audit->log('rule.rolled_back', $version, ['restored_from_version' => $target->version], $admin);

            return $version;
        });
    }

    /**
     * Run a test purchase through the engine using this version in place of
     * the rule's current published version. Nothing is stored.
     */
    public function testCalculation(RewardRuleVersion $version, array $input): ComparisonResult
    {
        $version->loadMissing('rule.cardProduct.issuer', 'rule.cardProduct.network', 'rule.cardProduct.programme', 'rule.cardProduct.rules.publishedVersion');
        $product = $version->rule->cardProduct;

        $rules = [];
        foreach ($product->rules as $rule) {
            if ($rule->id === $version->reward_rule_id) {
                $rules[] = (clone $version)->setRelation('rule', $rule)->toRuleData();
            } elseif ($rule->publishedVersion) {
                $rules[] = $rule->publishedVersion->setRelation('rule', $rule)->toRuleData();
            }
        }

        $candidate = new CardCandidate(
            cardProductId: $product->id,
            name: $product->name,
            issuerId: $product->issuer_id,
            issuerName: $product->issuer->name,
            network: $product->network->key,
            programme: $product->programme ? new ProgrammeData($product->programme->id, $product->programme->name,
                $product->programme->reference_value_paise === null ? null : (string) $product->programme->reference_value_paise,
                $product->programme->value_basis) : null,
            rules: $rules,
            forexMarkupBps: $product->forex_markup_bps,
        );

        $ctx = new PurchaseContext(
            amountPaise: (int) $input['amount_paise'],
            categoryId: $input['spending_category_id'] ?? null,
            merchantId: $input['merchant_id'] ?? null,
            paymentMethod: $input['payment_method'],
            date: new DateTimeImmutable(($input['date'] ?? now()->toDateString()).' 12:00:00'),
            international: (bool) ($input['international'] ?? false),
        );

        return $this->comparisons->engine()->compare($ctx, [$candidate], [], new DateTimeImmutable);
    }

    private function assertPublishable(RewardRuleVersion $version): void
    {
        $errors = [];
        if (! $version->source_url) {
            $errors['source_url'] = 'An official source link is required before review.';
        }
        if (! $version->last_verified_at) {
            $errors['last_verified_at'] = 'A verification date is required before review.';
        } elseif ($version->isTooStale()) {
            $errors['last_verified_at'] = 'The verification date is too old. Re-verify the source first.';
        }
        if (in_array($version->type, ['base_earn', 'accelerated_earn'], true) && ($version->per_spend_paise <= 0 || $version->earn_points <= 0)) {
            $errors['earn_points'] = 'Earn rules need points and a spend amount greater than zero.';
        }
        if ($version->type === 'accelerated_earn' && ! $version->spending_category_id && ! $version->merchant_id && ! $version->international_only) {
            $errors['spending_category_id'] = 'Category/merchant rules need a category, a merchant or the international-only flag.';
        }
        if ($version->type === 'cashback' && $version->cashback_bps <= 0) {
            $errors['cashback_bps'] = 'Cashback rules need a rate greater than zero.';
        }
        if ($version->type === 'exclusion' && ! $version->spending_category_id && ! $version->merchant_id && empty($version->payment_methods)) {
            $errors['spending_category_id'] = 'An exclusion must target a category, merchant or payment method.';
        }
        if ($version->cap_period !== 'none' && $version->cap_points === null && $version->cap_cashback_paise === null) {
            $errors['cap_period'] = 'A cap period needs a cap amount.';
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function supersedeCurrent(int $ruleId, ?int $exceptId): void
    {
        RewardRuleVersion::where('reward_rule_id', $ruleId)
            ->where('status', RewardRuleVersion::STATUS_PUBLISHED)
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
            ->update(['status' => RewardRuleVersion::STATUS_SUPERSEDED, 'updated_at' => now()]);
    }

    private function nextNumber(RewardRule $rule): int
    {
        return (int) RewardRuleVersion::where('reward_rule_id', $rule->id)->max('version') + 1;
    }

    private function newVersion(RewardRule $rule, Admin $admin, array $attributes, int $number): RewardRuleVersion
    {
        $version = new RewardRuleVersion($attributes);
        $version->reward_rule_id = $rule->id;
        $version->version = $number;
        $version->status = RewardRuleVersion::STATUS_DRAFT;
        $version->created_by_admin_id = $admin->id;
        $version->save();

        return $version;
    }
}
