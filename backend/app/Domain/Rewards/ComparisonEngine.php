<?php

declare(strict_types=1);

namespace App\Domain\Rewards;

use App\Domain\Support\Decimal;
use App\Domain\Support\Money;
use DateTimeImmutable;

/**
 * Deterministic rules engine that estimates the benefit of paying for one
 * purchase with each candidate card.
 *
 * Principles:
 *  - Only published, effective, sufficiently fresh rules are used.
 *  - Unknown data is reported, never guessed. If a value cannot be computed
 *    the option is left unranked and the reason is returned.
 *  - Money is integer paise. Points are integers. Point values are decimals
 *    (bcmath). Benefits round down, fees round up (conservative).
 */
final class ComparisonEngine
{
    public const VERSION = '1.0.0';

    public function __construct(
        private readonly int $staleWarningDays = 90,
        private readonly int $staleBlockDays = 365,
        private readonly int $closeCallBps = 10,
    ) {}

    /**
     * @param  list<CardCandidate>  $cards
     * @param  list<OfferData>  $offers
     */
    public function compare(PurchaseContext $ctx, array $cards, array $offers, DateTimeImmutable $now): ComparisonResult
    {
        if ($ctx->amountPaise <= 0) {
            throw new \InvalidArgumentException('Purchase amount must be greater than zero.');
        }
        if (! in_array($ctx->paymentMethod, PaymentMethod::ALL, true)) {
            throw new \InvalidArgumentException('Unsupported payment method.');
        }

        $results = [];
        foreach ($cards as $card) {
            $results[] = $this->evaluateCard($ctx, $card, $offers, $now);
        }

        $ranked = array_values(array_filter($results, fn (OptionResult $o) => $o->isRankable()));
        $unranked = array_values(array_filter($results, fn (OptionResult $o) => ! $o->isRankable()));

        $order = [OptionResult::COMPLETE => 0, OptionResult::PARTIAL => 1, OptionResult::INSUFFICIENT => 2];
        usort($ranked, function (OptionResult $a, OptionResult $b) use ($order) {
            return [$b->effectiveBenefitPaise, $order[$a->completeness], $a->card->name, $a->card->cardProductId]
                <=> [$a->effectiveBenefitPaise, $order[$b->completeness], $b->card->name, $b->card->cardProductId];
        });

        $warnings = [
            'These are estimates based on the card terms TrivCash has on record. Issuers can change terms at any time; confirm with your bank before relying on a result.',
        ];

        if ($cards === []) {
            return new ComparisonResult(ComparisonResult::DECISION_CANNOT_DETERMINE, null, [], [], $warnings,
                'Add at least one card to compare.', self::VERSION, $now, $ctx);
        }

        if ($ranked === []) {
            return new ComparisonResult(ComparisonResult::DECISION_CANNOT_DETERMINE, null, [], $unranked, $warnings,
                'We cannot reliably compare these cards for this purchase. The missing information is listed for each card.',
                self::VERSION, $now, $ctx);
        }

        $best = $ranked[0];
        $decision = ComparisonResult::DECISION_RECOMMENDED;
        $reasons = [];

        if ($best->completeness !== OptionResult::COMPLETE) {
            $decision = ComparisonResult::DECISION_TENTATIVE;
            $reasons[] = 'the top result relies on estimates or incomplete data';
        }
        if (isset($ranked[1])) {
            $threshold = max(100, intdiv($ctx->amountPaise * $this->closeCallBps, 10000));
            if ($best->effectiveBenefitPaise - $ranked[1]->effectiveBenefitPaise <= $threshold) {
                $decision = ComparisonResult::DECISION_TENTATIVE;
                $reasons[] = 'the top two options are within '.Money::format($threshold).' of each other';
            }
        }
        $undetermined = array_filter($unranked, fn (OptionResult $o) => $o->status === OptionResult::STATUS_CANNOT_DETERMINE
            || ($o->effectiveBenefitPaise === null && $o->status !== OptionResult::STATUS_NO_REWARD));
        if ($undetermined !== []) {
            $decision = ComparisonResult::DECISION_TENTATIVE;
            $reasons[] = count($undetermined).' card(s) could not be valued and might be better';
        }
        if ($best->effectiveBenefitPaise <= 0) {
            $decision = ComparisonResult::DECISION_TENTATIVE;
            $reasons[] = 'no card offers a positive benefit for this purchase';
        }

        $summary = $decision === ComparisonResult::DECISION_RECOMMENDED
            ? sprintf('%s gives the highest estimated benefit: %s (%s).', $best->card->name,
                Money::format($best->effectiveBenefitPaise), self::formatRate($best->effectiveRateBps))
            : sprintf('%s looks best at an estimated %s, but treat this as tentative because %s.', $best->card->name,
                Money::format($best->effectiveBenefitPaise), implode('; ', $reasons));

        return new ComparisonResult($decision, $best, $ranked, $unranked, $warnings, $summary, self::VERSION, $now, $ctx);
    }

    public static function formatRate(?int $bps): string
    {
        if ($bps === null) {
            return 'rate unknown';
        }

        return rtrim(rtrim(number_format($bps / 100, 2, '.', ''), '0'), '.').'% effective';
    }

    /** @param list<OfferData> $offers */
    private function evaluateCard(PurchaseContext $ctx, CardCandidate $card, array $offers, DateTimeImmutable $now): OptionResult
    {
        $o = new OptionResult($card);
        $amount = $ctx->amountPaise;

        // 1. Rules that are in effect on the purchase date and fresh enough to use.
        $usable = [];
        foreach ($card->rules as $rule) {
            if ($rule->effectiveFrom !== null && $rule->effectiveFrom > $ctx->date) {
                continue;
            }
            if ($rule->effectiveTo !== null && $rule->effectiveTo < $ctx->date) {
                $o->warnings[] = "Rule \"{$rule->name}\" ended on {$rule->effectiveTo->format('j M Y')} and was not used.";

                continue;
            }
            if ($rule->lastVerifiedAt === null) {
                $o->warnings[] = "Rule \"{$rule->name}\" has never been verified and was not used.";
                $o->downgrade(OptionResult::PARTIAL);

                continue;
            }
            $age = (int) $rule->lastVerifiedAt->diff($now)->days;
            if ($age > $this->staleBlockDays) {
                $o->warnings[] = "Rule \"{$rule->name}\" was last verified {$age} days ago, which is too old to rely on. It was not used.";
                $o->downgrade(OptionResult::PARTIAL);
                $o->source("Rule: {$rule->name}", $rule->sourceUrl, $rule->lastVerifiedAt, true);

                continue;
            }
            if ($age > $this->staleWarningDays) {
                $o->warnings[] = "Rule \"{$rule->name}\" was last verified {$age} days ago and may be out of date.";
                $o->downgrade(OptionResult::PARTIAL);
            }
            $usable[] = $rule;
        }

        if ($usable === []) {
            $o->status = OptionResult::STATUS_CANNOT_DETERMINE;
            $o->completeness = OptionResult::INSUFFICIENT;
            $o->pointsEarned = null;
            $o->pointsValuePaise = null;
            $o->reasons[] = 'TrivCash has no current, verified reward rules for this card.';
            $o->missingData[] = 'Verified reward rules for '.$card->name;

            return $o;
        }

        // 2. Exclusions.
        $excludedBy = null;
        foreach ($usable as $rule) {
            if ($rule->type === RuleType::EXCLUSION && $this->exclusionMatches($rule, $ctx)) {
                $excludedBy = $rule;
                break;
            }
        }

        $rewardPoints = 0;
        $rewardCashback = 0;
        $earnKnown = true;

        if ($excludedBy !== null) {
            $o->line('info', 'No rewards for this purchase', $excludedBy->name);
            $o->reasons[] = "Excluded from rewards: {$excludedBy->name}.";
            $this->recordRule($o, $excludedBy, $now);
        } else {
            [$rewardPoints, $earnKnown] = $this->evaluatePoints($o, $ctx, $usable, $card, $now);
            $rewardCashback = $this->evaluateCashback($o, $ctx, $usable, $card, $now);
        }

        // 3. Value the points.
        $rewardPointsValue = 0;
        if (! $earnKnown) {
            $rewardPointsValue = null;
        } elseif ($rewardPoints > 0) {
            $rewardPointsValue = $this->valuePoints($o, $card, $rewardPoints);
        }

        // 4. Fees.
        $fees = 0;
        if ($ctx->international) {
            if ($card->forexMarkupBps === null) {
                $o->missingData[] = 'Foreign currency markup for this card';
                $o->downgrade(OptionResult::PARTIAL);
                $fees = null;
            } else {
                $fees = intdiv($amount * $card->forexMarkupBps + 9999, 10000);
                $o->line('fee', 'Foreign currency markup', self::bpsLabel($card->forexMarkupBps).' of purchase', -$fees);
                $o->assumptions[] = 'Forex markup excludes GST on the markup, which issuers usually charge separately.';
            }
        }

        // 5. Offers.
        [$offerDiscount, $offerCashback, $offerBonusPoints, $offerStacking] = $this->evaluateOffers($o, $ctx, $card, $offers, $now);
        $offerBonusValue = 0;
        if ($offerBonusPoints > 0) {
            $offerBonusValue = $this->valuePoints($o, $card, $offerBonusPoints, 'offer bonus points');
        }

        // 6. Combine.
        $rewardTotal = ($rewardPointsValue === null) ? null : $rewardPointsValue + $rewardCashback;
        $offerTotal = ($offerBonusValue === null) ? null : $offerDiscount + $offerCashback + $offerBonusValue;

        $o->cashbackPaise = $rewardCashback;
        $o->instantDiscountPaise = $offerDiscount;
        $o->offerCashbackPaise = $offerCashback;
        $o->bonusPoints = $offerBonusPoints;
        $o->pointsEarned = $earnKnown ? $rewardPoints : null;
        $o->pointsValuePaise = $rewardPointsValue;
        $o->feesPaise = $fees ?? 0;

        $hasOffers = $o->appliedOffers !== [];
        if ($hasOffers && $offerStacking !== true) {
            // Offer and card rewards may not combine: take the better of the two, conservatively.
            if ($rewardTotal === null || $offerTotal === null) {
                $benefit = null;
            } elseif ($offerTotal >= $rewardTotal) {
                $benefit = $offerTotal;
                if ($rewardTotal > 0) {
                    $o->line('info', 'Card rewards not added', 'The offer may not combine with card rewards, so only the offer is counted.');
                }
                $o->pointsEarned = 0;
                $o->pointsValuePaise = 0;
                $o->cashbackPaise = 0;
            } else {
                $benefit = $rewardTotal;
                $o->line('info', 'Offer not added', 'Card rewards are worth more than the offer, and the two may not combine.');
                $o->instantDiscountPaise = 0;
                $o->offerCashbackPaise = 0;
                $o->bonusPoints = 0;
            }
        } else {
            $benefit = ($rewardTotal === null || $offerTotal === null) ? null : $rewardTotal + $offerTotal;
        }

        if ($fees === null) {
            $benefit = null;
            $o->reasons[] = 'The total cannot be calculated without the foreign currency markup.';
        } elseif ($benefit !== null) {
            $benefit -= $fees;
        }

        $o->effectiveBenefitPaise = $benefit;
        $o->effectiveRateBps = $benefit === null ? null : intdiv($benefit * 10000, $amount);

        if ($excludedBy !== null && ($benefit ?? 0) <= 0 && ! $hasOffers) {
            $o->status = OptionResult::STATUS_NO_REWARD;
        } elseif ($earnKnown && $rewardPoints === 0 && $rewardCashback === 0 && ! $hasOffers && $excludedBy === null) {
            $o->status = OptionResult::STATUS_NO_REWARD;
        }
        if (! $earnKnown) {
            $o->status = OptionResult::STATUS_CANNOT_DETERMINE;
            $o->downgrade(OptionResult::INSUFFICIENT);
        }

        return $o;
    }

    private function exclusionMatches(RuleData $rule, PurchaseContext $ctx): bool
    {
        $hasScope = $rule->categoryId !== null || $rule->merchantId !== null || $rule->paymentMethods !== null;
        if (! $hasScope) {
            return false; // An unscoped exclusion is a data error; never exclude everything silently.
        }
        if ($rule->categoryId !== null && $rule->categoryId !== $ctx->categoryId) {
            return false;
        }
        if ($rule->merchantId !== null && $rule->merchantId !== $ctx->merchantId) {
            return false;
        }
        if ($rule->paymentMethods !== null && ! in_array($ctx->paymentMethod, $rule->paymentMethods, true)) {
            return false;
        }

        return true;
    }

    /** Whether a rule's scope and conditions apply. Returns a reason string when it does not. */
    private function ruleBlocker(RuleData $rule, PurchaseContext $ctx): ?string
    {
        if ($rule->merchantId !== null && $rule->merchantId !== $ctx->merchantId) {
            return 'scope';
        }
        if ($rule->categoryId !== null && $rule->categoryId !== $ctx->categoryId) {
            return 'scope';
        }
        if ($rule->appliesInternationalOnly && ! $ctx->international) {
            return 'scope';
        }
        if ($rule->paymentMethods !== null && ! in_array($ctx->paymentMethod, $rule->paymentMethods, true)) {
            return "\"{$rule->name}\" does not apply to ".strtolower(PaymentMethod::label($ctx->paymentMethod)).'.';
        }
        if ($rule->excludedPaymentMethods !== null && in_array($ctx->paymentMethod, $rule->excludedPaymentMethods, true)) {
            return "\"{$rule->name}\" excludes ".strtolower(PaymentMethod::label($ctx->paymentMethod)).'.';
        }
        if ($ctx->amountPaise < $rule->minTransactionPaise) {
            return "\"{$rule->name}\" needs a minimum transaction of ".Money::format($rule->minTransactionPaise).'.';
        }

        return null;
    }

    /**
     * @param  list<RuleData>  $rules
     * @return array{0:int,1:bool} [points, known]
     */
    private function evaluatePoints(OptionResult $o, PurchaseContext $ctx, array $rules, CardCandidate $card, DateTimeImmutable $now): array
    {
        $earnRules = array_values(array_filter($rules, fn (RuleData $r) => in_array($r->type, [RuleType::BASE_EARN, RuleType::ACCELERATED_EARN], true)));
        $hasCashbackRules = (bool) array_filter($rules, fn (RuleData $r) => $r->type === RuleType::CASHBACK);

        if ($earnRules === []) {
            return [0, true];
        }

        $base = null;
        $baseExists = false;
        $accelerated = [];
        foreach ($earnRules as $rule) {
            if ($rule->perSpendPaise <= 0 || $rule->earnPoints < 0) {
                $o->warnings[] = "Rule \"{$rule->name}\" has an invalid earn rate and was ignored.";

                continue;
            }
            if ($rule->type === RuleType::BASE_EARN) {
                $baseExists = true;
            }
            if ($rule->type === RuleType::ACCELERATED_EARN && $rule->categoryId === null && $rule->merchantId === null && ! $rule->appliesInternationalOnly) {
                $o->warnings[] = "Rule \"{$rule->name}\" has no category or merchant scope and was ignored.";

                continue;
            }
            $blocker = $this->ruleBlocker($rule, $ctx);
            if ($blocker === 'scope') {
                if ($rule->categoryId !== null && $ctx->categoryId === null) {
                    $o->missingData[] = 'Purchase category (category bonuses were not considered)';
                    $o->downgrade(OptionResult::PARTIAL);
                }

                continue;
            }
            if ($blocker !== null) {
                $o->line('info', 'Rule not applied', $blocker);

                continue;
            }
            if ($rule->type === RuleType::BASE_EARN) {
                $base = $base === null || $this->rateCmp($rule, $base) > 0 ? $rule : $base;
            } else {
                $accelerated[] = $rule;
            }
        }

        usort($accelerated, function (RuleData $a, RuleData $b) {
            if (self::specificity($a) !== self::specificity($b)) {
                return self::specificity($b) <=> self::specificity($a);
            }
            $rate = $this->rateCmp($b, $a);

            return $rate !== 0 ? $rate : $a->id <=> $b->id;
        });
        $accel = $accelerated[0] ?? null;

        if ($accel === null && $base === null) {
            if ($baseExists) {
                $o->reasons[] = 'This purchase does not meet the conditions of any reward rule on this card.';

                return [0, true];
            }
            if ($hasCashbackRules) {
                return [0, true];
            }
            $o->missingData[] = 'A reward rule covering this purchase type';
            $o->reasons[] = 'No verified rule describes what this card earns on this purchase.';

            return [0, false];
        }

        $total = 0;
        if ($accel !== null) {
            $total += $this->earnFromRule($o, $accel, $ctx, $card, $now);
            if ($accel->stacksWithBase && $base !== null) {
                $total += $this->earnFromRule($o, $base, $ctx, $card, $now);
            }
        } else {
            $total += $this->earnFromRule($o, $base, $ctx, $card, $now);
        }

        return [$total, true];
    }

    private function earnFromRule(OptionResult $o, RuleData $rule, PurchaseContext $ctx, CardCandidate $card, DateTimeImmutable $now): int
    {
        $blocks = intdiv($ctx->amountPaise, $rule->perSpendPaise);
        $points = $blocks * $rule->earnPoints;
        $detail = sprintf('%d point(s) per %s spent; %d full block(s)', $rule->earnPoints, Money::format($rule->perSpendPaise, false), $blocks);

        $points = $this->applyCap($o, $rule, $points, $card->capUsage?->pointsUsed, 'points', $detail);
        $o->line('earn', $rule->name, $detail, null, $points);
        $this->recordRule($o, $rule, $now);

        return $points;
    }

    /** @param list<RuleData> $rules */
    private function evaluateCashback(OptionResult $o, PurchaseContext $ctx, array $rules, CardCandidate $card, DateTimeImmutable $now): int
    {
        $candidates = [];
        foreach ($rules as $rule) {
            if ($rule->type !== RuleType::CASHBACK || $rule->cashbackBps <= 0) {
                continue;
            }
            $blocker = $this->ruleBlocker($rule, $ctx);
            if ($blocker === 'scope') {
                if ($rule->categoryId !== null && $ctx->categoryId === null) {
                    $o->missingData[] = 'Purchase category (category cashback was not considered)';
                    $o->downgrade(OptionResult::PARTIAL);
                }

                continue;
            }
            if ($blocker !== null) {
                $o->line('info', 'Rule not applied', $blocker);

                continue;
            }
            $candidates[] = $rule;
        }
        if ($candidates === []) {
            return 0;
        }
        usort($candidates, function (RuleData $a, RuleData $b) {
            if (self::specificity($a) !== self::specificity($b)) {
                return self::specificity($b) <=> self::specificity($a);
            }

            return $b->cashbackBps !== $a->cashbackBps ? $b->cashbackBps <=> $a->cashbackBps : $a->id <=> $b->id;
        });
        $rule = $candidates[0];
        $cashback = Money::applyBpsFloor($ctx->amountPaise, $rule->cashbackBps);
        $detail = self::bpsLabel($rule->cashbackBps).' cashback';
        $cashback = $this->applyCap($o, $rule, $cashback, $card->capUsage?->cashbackUsedPaise, 'cashback', $detail);
        $o->line('cashback', $rule->name, $detail, $cashback);
        $this->recordRule($o, $rule, $now);

        return $cashback;
    }

    private function applyCap(OptionResult $o, RuleData $rule, int $value, ?int $used, string $unit, string &$detail): int
    {
        $cap = $unit === 'points' ? $rule->capPoints : $rule->capCashbackPaise;
        if ($rule->capPeriod === CapPeriod::NONE || $cap === null) {
            return $value;
        }
        $capLabel = $unit === 'points' ? Money::formatPoints($cap).' points' : Money::format($cap);
        $periodLabel = str_replace('_', ' ', $rule->capPeriod);

        if ($rule->capPeriod === CapPeriod::TRANSACTION) {
            if ($value > $cap) {
                $detail .= "; capped at {$capLabel} per transaction";

                return $cap;
            }

            return $value;
        }

        if ($used === null) {
            $o->warnings[] = "\"{$rule->name}\" has a {$capLabel} cap per {$periodLabel}. Your usage this period is unknown, so the actual amount may be lower.";
            $o->missingData[] = "How much of the {$periodLabel} cap you have already used";
            $o->downgrade(OptionResult::PARTIAL);
            if ($value > $cap) {
                $detail .= "; limited to the {$capLabel} {$periodLabel} cap";

                return $cap;
            }

            return $value;
        }

        $remaining = max(0, $cap - max(0, $used));
        if ($value > $remaining) {
            $detail .= "; only {$remaining} of the {$periodLabel} cap remains";
            $o->assumptions[] = 'Cap usage is as you entered it.';

            return $remaining;
        }
        $o->assumptions[] = 'Cap usage is as you entered it.';

        return $value;
    }

    private function valuePoints(OptionResult $o, CardCandidate $card, int $points, string $what = 'reward points'): ?int
    {
        $programme = $card->programme;
        if ($programme === null || $programme->referenceValuePaise === null) {
            $o->missingData[] = 'A reference value for '.($programme->name ?? 'this card\'s points').', so the rupee value of '.$what.' cannot be estimated';
            $o->downgrade(OptionResult::PARTIAL);
            $o->reasons[] = 'Points can be counted but not valued in rupees.';

            return null;
        }
        $value = Decimal::floorInt(Decimal::mul($points, $programme->referenceValuePaise));
        $o->line('estimate', 'Estimated value of '.$what, sprintf('%s points × %s paise per point%s',
            Money::formatPoints($points), rtrim(rtrim($programme->referenceValuePaise, '0'), '.'),
            $programme->valueBasis ? " ({$programme->valueBasis})" : ''), $value);
        $o->assumptions[] = "{$programme->name} points are valued at ".rtrim(rtrim($programme->referenceValuePaise, '0'), '.').' paise each. The real value depends on how you redeem.';
        if ($programme->valueSourceUrl) {
            $o->source("{$programme->name} point value basis", $programme->valueSourceUrl, null);
        }

        return $value;
    }

    /**
     * @param  list<OfferData>  $offers
     * @return array{0:int,1:int,2:int,3:bool|null} discount, cashback, bonus points, stackable-with-rewards
     */
    private function evaluateOffers(OptionResult $o, PurchaseContext $ctx, CardCandidate $card, array $offers, DateTimeImmutable $now): array
    {
        $applicable = [];
        foreach ($offers as $offer) {
            // Relevance: only consider offers for this merchant/category (or global ones).
            if ($offer->merchantId !== null && $offer->merchantId !== $ctx->merchantId) {
                continue;
            }
            if ($offer->categoryIds !== null && ! in_array($ctx->categoryId, $offer->categoryIds, true)) {
                continue;
            }
            if ($offer->cardProductIds !== null && ! in_array($card->cardProductId, $offer->cardProductIds, true)) {
                continue;
            }
            if ($offer->issuerIds !== null && ! in_array($card->issuerId, $offer->issuerIds, true)) {
                continue;
            }
            $reason = $this->offerBlocker($offer, $ctx, $card, $now);
            if ($reason !== null) {
                $o->rejectedOffers[] = ['id' => $offer->id, 'title' => $offer->title, 'reason' => $reason];

                continue;
            }
            $benefit = $offer->flatBenefitPaise + Money::applyBpsFloor($ctx->amountPaise, $offer->discountBps);
            if ($offer->maxBenefitPaise !== null) {
                $benefit = min($benefit, $offer->maxBenefitPaise);
            }
            $applicable[] = [$offer, $benefit];
        }

        if ($applicable === []) {
            return [0, 0, 0, null];
        }

        // Rank by rupee benefit (bonus points count by number only for ordering).
        usort($applicable, fn ($a, $b) => [$b[1], $b[0]->bonusPoints, $a[0]->id] <=> [$a[1], $a[0]->bonusPoints, $b[0]->id]);
        $allStack = count(array_filter($applicable, fn ($x) => $x[0]->stackableWithOtherOffers)) === count($applicable);
        if (! $allStack && count($applicable) > 1) {
            foreach (array_slice($applicable, 1) as [$skipped]) {
                $o->rejectedOffers[] = ['id' => $skipped->id, 'title' => $skipped->title, 'reason' => 'Cannot be combined with a better offer that applies.'];
            }
            $applicable = [$applicable[0]];
        }

        $discount = 0;
        $cashback = 0;
        $bonus = 0;
        $stackable = true;
        foreach ($applicable as [$offer, $benefit]) {
            $verifiedLabel = $offer->userEntered ? ' (entered by you, not verified by TrivCash)' : '';
            if ($offer->userEntered) {
                $o->downgrade(OptionResult::PARTIAL);
                $o->assumptions[] = "\"{$offer->title}\" was entered by you and has not been verified.";
            }
            switch ($offer->benefitKind) {
                case OfferData::KIND_INSTANT_DISCOUNT:
                    $discount += $benefit;
                    $o->line('discount', $offer->title.$verifiedLabel, $this->offerDetail($offer), $benefit);
                    break;
                case OfferData::KIND_CASHBACK:
                    $cashback += $benefit;
                    $o->line('cashback', $offer->title.$verifiedLabel, $this->offerDetail($offer), $benefit);
                    $o->assumptions[] = "Offer cashback for \"{$offer->title}\" is usually credited later and depends on the issuer's validation.";
                    break;
                case OfferData::KIND_BONUS_POINTS:
                    $bonus += $offer->bonusPoints;
                    $o->line('earn', $offer->title.$verifiedLabel, 'Bonus points from offer', null, $offer->bonusPoints);
                    break;
            }
            if ($offer->stackableWithRewards === null) {
                $stackable = false;
                $o->warnings[] = "The terms of \"{$offer->title}\" don't say whether card rewards also apply, so we assumed they don't.";
                $o->downgrade(OptionResult::PARTIAL);
            } elseif ($offer->stackableWithRewards === false) {
                $stackable = false;
            }
            if ($offer->lastVerifiedAt !== null && (int) $offer->lastVerifiedAt->diff($now)->days > $this->staleWarningDays) {
                $o->warnings[] = "Offer \"{$offer->title}\" was last verified more than {$this->staleWarningDays} days ago.";
                $o->downgrade(OptionResult::PARTIAL);
            }
            $o->appliedOffers[] = ['id' => $offer->id, 'title' => $offer->title, 'kind' => $offer->benefitKind,
                'benefit_paise' => $offer->benefitKind === OfferData::KIND_BONUS_POINTS ? null : $benefit,
                'bonus_points' => $offer->benefitKind === OfferData::KIND_BONUS_POINTS ? $offer->bonusPoints : null,
                'user_entered' => $offer->userEntered, 'ends_at' => $offer->endsAt?->format(DATE_ATOM)];
            $o->source('Offer: '.$offer->title, $offer->sourceUrl, $offer->lastVerifiedAt);
        }

        return [$discount, $cashback, $bonus, $stackable];
    }

    private function offerBlocker(OfferData $offer, PurchaseContext $ctx, CardCandidate $card, DateTimeImmutable $now): ?string
    {
        if ($offer->status !== 'active') {
            return 'Offer is '.str_replace('_', ' ', $offer->status).'.';
        }
        if ($offer->startsAt !== null && $ctx->date < $offer->startsAt->setTime(0, 0)) {
            return 'Offer starts on '.$offer->startsAt->format('j M Y').'.';
        }
        if ($offer->endsAt !== null && $ctx->date > $offer->endsAt) {
            return 'Offer ended on '.$offer->endsAt->format('j M Y').'.';
        }
        if (! $offer->userEntered && $offer->lastVerifiedAt === null) {
            return 'Offer has not been verified.';
        }
        if ($offer->networks !== null && ! in_array($card->network, $offer->networks, true)) {
            return 'Not valid on '.strtoupper($card->network).' cards.';
        }
        if ($offer->paymentMethods !== null && ! in_array($ctx->paymentMethod, $offer->paymentMethods, true)) {
            return 'Not valid for '.strtolower(PaymentMethod::label($ctx->paymentMethod)).'.';
        }
        if ($ctx->amountPaise < $offer->minSpendPaise) {
            return 'Needs a minimum spend of '.Money::format($offer->minSpendPaise).'.';
        }

        return null;
    }

    private function offerDetail(OfferData $offer): string
    {
        $parts = [];
        if ($offer->discountBps > 0) {
            $parts[] = self::bpsLabel($offer->discountBps);
        }
        if ($offer->flatBenefitPaise > 0) {
            $parts[] = Money::format($offer->flatBenefitPaise, false).' flat';
        }
        if ($offer->maxBenefitPaise !== null) {
            $parts[] = 'up to '.Money::format($offer->maxBenefitPaise, false);
        }
        if ($offer->minSpendPaise > 0) {
            $parts[] = 'min spend '.Money::format($offer->minSpendPaise, false);
        }

        return implode(', ', $parts);
    }

    private function recordRule(OptionResult $o, RuleData $rule, DateTimeImmutable $now): void
    {
        $age = $rule->lastVerifiedAt ? (int) $rule->lastVerifiedAt->diff($now)->days : null;
        $stale = $age === null || $age > $this->staleWarningDays;
        $o->appliedRule ??= [
            'rule_id' => $rule->id,
            'version_id' => $rule->versionId,
            'version' => $rule->versionNumber,
            'name' => $rule->name,
            'source_url' => $rule->sourceUrl,
            'last_verified_at' => $rule->lastVerifiedAt?->format(DATE_ATOM),
            'stale' => $stale,
        ];
        $o->source('Rule: '.$rule->name, $rule->sourceUrl, $rule->lastVerifiedAt, $stale);
    }

    private static function specificity(RuleData $rule): int
    {
        return $rule->merchantId !== null ? 2 : ($rule->categoryId !== null ? 1 : 0);
    }

    /** Compare earn rates a and b exactly: earnA/perA vs earnB/perB. */
    private function rateCmp(RuleData $a, RuleData $b): int
    {
        return ($a->earnPoints * $b->perSpendPaise) <=> ($b->earnPoints * $a->perSpendPaise);
    }

    public static function bpsLabel(int $bps): string
    {
        return rtrim(rtrim(number_format($bps / 100, 2, '.', ''), '0'), '.').'%';
    }
}
