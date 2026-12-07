<?php

namespace Tests\Unit\Domain;

use App\Domain\Rewards\CapPeriod;
use App\Domain\Rewards\CapUsage;
use App\Domain\Rewards\CardCandidate;
use App\Domain\Rewards\ComparisonEngine;
use App\Domain\Rewards\ComparisonResult;
use App\Domain\Rewards\OfferData;
use App\Domain\Rewards\OptionResult;
use App\Domain\Rewards\PaymentMethod;
use App\Domain\Rewards\ProgrammeData;
use App\Domain\Rewards\PurchaseContext;
use App\Domain\Rewards\RuleData;
use App\Domain\Rewards\RuleType;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class ComparisonEngineTest extends TestCase
{
    private const DINING = 10;

    private const FUEL = 11;

    private const SHOPPING = 12;

    private const MERCHANT_A = 100;

    private DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->now = new DateTimeImmutable('2026-12-01 10:00:00');
    }

    private function ctx(int $amount = 1_000_000, ?int $category = self::DINING, ?int $merchant = null, string $method = PaymentMethod::ONLINE, bool $intl = false): PurchaseContext
    {
        return new PurchaseContext($amount, $category, $merchant, $method, $this->now, $intl);
    }

    private function rule(array $o = []): RuleData
    {
        static $id = 1;
        $id++;

        return new RuleData(
            id: $o['id'] ?? $id,
            versionId: $o['versionId'] ?? $id,
            versionNumber: 1,
            type: $o['type'] ?? RuleType::BASE_EARN,
            name: $o['name'] ?? 'Base rate',
            categoryId: $o['categoryId'] ?? null,
            merchantId: $o['merchantId'] ?? null,
            earnPoints: $o['earnPoints'] ?? 2,
            perSpendPaise: $o['perSpendPaise'] ?? 15_000,
            cashbackBps: $o['cashbackBps'] ?? 0,
            minTransactionPaise: $o['min'] ?? 0,
            capPeriod: $o['capPeriod'] ?? CapPeriod::NONE,
            capPoints: $o['capPoints'] ?? null,
            capCashbackPaise: $o['capCashback'] ?? null,
            paymentMethods: $o['methods'] ?? null,
            excludedPaymentMethods: $o['excludedMethods'] ?? null,
            stacksWithBase: $o['stacks'] ?? false,
            effectiveFrom: $o['from'] ?? new DateTimeImmutable('2026-01-01'),
            effectiveTo: $o['to'] ?? null,
            sourceUrl: 'https://issuer.example/terms',
            lastVerifiedAt: array_key_exists('verified', $o) ? $o['verified'] : new DateTimeImmutable('2026-11-15'),
        );
    }

    private function card(int $id, array $rules, ?string $pointValue = '25', array $o = []): CardCandidate
    {
        return new CardCandidate(
            cardProductId: $id,
            name: $o['name'] ?? "Card {$id}",
            issuerId: $o['issuer'] ?? 1,
            issuerName: 'Demo Bank',
            network: $o['network'] ?? 'visa',
            programme: array_key_exists('programme', $o) ? $o['programme'] : new ProgrammeData(1, 'Demo Points', $pointValue, 'statement credit'),
            rules: $rules,
            userCardId: $id * 10,
            capUsage: $o['capUsage'] ?? null,
            forexMarkupBps: $o['forex'] ?? null,
        );
    }

    private function offer(array $o = []): OfferData
    {
        return new OfferData(
            id: $o['id'] ?? 1,
            title: $o['title'] ?? '10% off',
            benefitKind: $o['kind'] ?? OfferData::KIND_INSTANT_DISCOUNT,
            discountBps: $o['bps'] ?? 1000,
            flatBenefitPaise: $o['flat'] ?? 0,
            bonusPoints: $o['bonus'] ?? 0,
            maxBenefitPaise: $o['max'] ?? null,
            minSpendPaise: $o['min'] ?? 0,
            startsAt: $o['starts'] ?? new DateTimeImmutable('2026-11-01'),
            endsAt: $o['ends'] ?? new DateTimeImmutable('2026-12-31 23:59:59'),
            status: $o['status'] ?? 'active',
            cardProductIds: $o['cards'] ?? null,
            issuerIds: $o['issuers'] ?? null,
            networks: $o['networks'] ?? null,
            merchantId: $o['merchant'] ?? self::MERCHANT_A,
            categoryIds: $o['categories'] ?? null,
            paymentMethods: $o['methods'] ?? null,
            stackableWithRewards: array_key_exists('stack', $o) ? $o['stack'] : true,
            stackableWithOtherOffers: $o['stackOffers'] ?? false,
            sourceUrl: 'https://bank.example/offer',
            lastVerifiedAt: array_key_exists('verified', $o) ? $o['verified'] : new DateTimeImmutable('2026-11-20'),
            userEntered: $o['user'] ?? false,
        );
    }

    private function engine(): ComparisonEngine
    {
        return new ComparisonEngine(staleWarningDays: 90, staleBlockDays: 365);
    }

    private function option(ComparisonResult $r, int $cardId): OptionResult
    {
        foreach ([...$r->ranked, ...$r->unranked] as $o) {
            if ($o->card->cardProductId === $cardId) {
                return $o;
            }
        }
        $this->fail("Card {$cardId} not in result");
    }

    public function test_base_points_use_full_spend_blocks_and_point_value(): void
    {
        // ₹10,000 at 2 pts / ₹150 => floor(10000/150)=66 blocks => 132 pts; 132 * 25 paise = ₹33.00
        $r = $this->engine()->compare($this->ctx(), [$this->card(1, [$this->rule()])], [], $this->now);
        $o = $this->option($r, 1);
        $this->assertSame(132, $o->pointsEarned);
        $this->assertSame(3300, $o->pointsValuePaise);
        $this->assertSame(3300, $o->effectiveBenefitPaise);
        $this->assertSame(33, $o->effectiveRateBps);
        $this->assertSame(OptionResult::COMPLETE, $o->completeness);
        $this->assertSame(ComparisonResult::DECISION_RECOMMENDED, $r->decision);
    }

    public function test_multiple_cards_are_ranked_by_effective_benefit(): void
    {
        $low = $this->card(1, [$this->rule()]);
        $high = $this->card(2, [$this->rule(['type' => RuleType::CASHBACK, 'cashbackBps' => 150])]);
        $r = $this->engine()->compare($this->ctx(), [$low, $high], [], $this->now);
        $this->assertSame(2, $r->best->card->cardProductId);
        $this->assertSame(15000, $r->best->effectiveBenefitPaise);
        $this->assertCount(2, $r->ranked);
    }

    public function test_unsupported_card_cannot_be_determined_and_makes_result_tentative(): void
    {
        $known = $this->card(1, [$this->rule()]);
        $unknown = $this->card(2, []);
        $r = $this->engine()->compare($this->ctx(), [$known, $unknown], [], $this->now);
        $o = $this->option($r, 2);
        $this->assertSame(OptionResult::STATUS_CANNOT_DETERMINE, $o->status);
        $this->assertNull($o->effectiveBenefitPaise);
        $this->assertSame(ComparisonResult::DECISION_TENTATIVE, $r->decision);
    }

    public function test_all_cards_unsupported_returns_cannot_determine(): void
    {
        $r = $this->engine()->compare($this->ctx(), [$this->card(1, []), $this->card(2, [])], [], $this->now);
        $this->assertSame(ComparisonResult::DECISION_CANNOT_DETERMINE, $r->decision);
        $this->assertNull($r->best);
    }

    public function test_category_rule_overrides_base_rule(): void
    {
        $card = $this->card(1, [
            $this->rule(),
            $this->rule(['type' => RuleType::ACCELERATED_EARN, 'name' => 'Dining 10x', 'categoryId' => self::DINING, 'earnPoints' => 20]),
        ]);
        $o = $this->option($this->engine()->compare($this->ctx(), [$card], [], $this->now), 1);
        $this->assertSame(66 * 20, $o->pointsEarned);

        $fuel = $this->option($this->engine()->compare($this->ctx(category: self::FUEL), [$card], [], $this->now), 1);
        $this->assertSame(132, $fuel->pointsEarned);
    }

    public function test_accelerated_rule_can_stack_with_base(): void
    {
        $card = $this->card(1, [
            $this->rule(),
            $this->rule(['type' => RuleType::ACCELERATED_EARN, 'categoryId' => self::DINING, 'earnPoints' => 4, 'stacks' => true]),
        ]);
        $o = $this->option($this->engine()->compare($this->ctx(), [$card], [], $this->now), 1);
        $this->assertSame(66 * 4 + 66 * 2, $o->pointsEarned);
    }

    public function test_merchant_rule_is_more_specific_than_category_rule(): void
    {
        $card = $this->card(1, [
            $this->rule(),
            $this->rule(['type' => RuleType::ACCELERATED_EARN, 'categoryId' => self::DINING, 'earnPoints' => 10]),
            $this->rule(['type' => RuleType::ACCELERATED_EARN, 'merchantId' => self::MERCHANT_A, 'earnPoints' => 6]),
        ]);
        $o = $this->option($this->engine()->compare($this->ctx(merchant: self::MERCHANT_A), [$card], [], $this->now), 1);
        $this->assertSame(66 * 6, $o->pointsEarned);
    }

    public function test_category_exclusion_yields_no_reward(): void
    {
        $card = $this->card(1, [
            $this->rule(),
            $this->rule(['type' => RuleType::EXCLUSION, 'name' => 'Fuel excluded', 'categoryId' => self::FUEL]),
        ]);
        $o = $this->option($this->engine()->compare($this->ctx(category: self::FUEL), [$card], [], $this->now), 1);
        $this->assertSame(OptionResult::STATUS_NO_REWARD, $o->status);
        $this->assertSame(0, $o->pointsEarned);
        $this->assertSame(0, $o->effectiveBenefitPaise);
        $this->assertStringContainsString('Fuel excluded', implode(' ', $o->reasons));
    }

    public function test_merchant_exclusion_and_unscoped_exclusion_is_ignored(): void
    {
        $card = $this->card(1, [
            $this->rule(),
            $this->rule(['type' => RuleType::EXCLUSION, 'name' => 'Merchant excluded', 'merchantId' => self::MERCHANT_A]),
            $this->rule(['type' => RuleType::EXCLUSION, 'name' => 'Broken exclusion']),
        ]);
        $excluded = $this->option($this->engine()->compare($this->ctx(merchant: self::MERCHANT_A), [$card], [], $this->now), 1);
        $this->assertSame(0, $excluded->pointsEarned);
        $other = $this->option($this->engine()->compare($this->ctx(merchant: 999), [$card], [], $this->now), 1);
        $this->assertSame(132, $other->pointsEarned);
    }

    public function test_payment_method_exclusion(): void
    {
        $card = $this->card(1, [$this->rule(['excludedMethods' => [PaymentMethod::WALLET_LOAD]])]);
        $o = $this->option($this->engine()->compare($this->ctx(method: PaymentMethod::WALLET_LOAD), [$card], [], $this->now), 1);
        $this->assertSame(0, $o->pointsEarned);
        $this->assertSame(OptionResult::STATUS_NO_REWARD, $o->status);
    }

    public function test_minimum_transaction_condition(): void
    {
        $card = $this->card(1, [$this->rule(['type' => RuleType::CASHBACK, 'cashbackBps' => 500, 'min' => 200_000, 'perSpendPaise' => 0])]);
        $below = $this->option($this->engine()->compare($this->ctx(amount: 199_999), [$card], [], $this->now), 1);
        $this->assertSame(0, $below->cashbackPaise);
        $at = $this->option($this->engine()->compare($this->ctx(amount: 200_000), [$card], [], $this->now), 1);
        $this->assertSame(10_000, $at->cashbackPaise);
    }

    public function test_known_cap_usage_limits_points(): void
    {
        $rule = $this->rule(['capPeriod' => CapPeriod::STATEMENT_CYCLE, 'capPoints' => 1000]);
        $card = $this->card(1, [$rule], o: ['capUsage' => new CapUsage(pointsUsed: 950)]);
        $o = $this->option($this->engine()->compare($this->ctx(), [$card], [], $this->now), 1);
        $this->assertSame(50, $o->pointsEarned);
        $this->assertSame(OptionResult::COMPLETE, $o->completeness);
    }

    public function test_unknown_cap_usage_is_partial_with_warning(): void
    {
        $rule = $this->rule(['capPeriod' => CapPeriod::CALENDAR_MONTH, 'capPoints' => 1000]);
        $card = $this->card(1, [$rule]);
        $r = $this->engine()->compare($this->ctx(), [$card], [], $this->now);
        $o = $this->option($r, 1);
        $this->assertSame(132, $o->pointsEarned);
        $this->assertSame(OptionResult::PARTIAL, $o->completeness);
        $this->assertStringContainsString('usage this period is unknown', implode(' ', $o->warnings));
        $this->assertSame(ComparisonResult::DECISION_TENTATIVE, $r->decision);
    }

    public function test_cashback_cap_per_transaction(): void
    {
        $card = $this->card(1, [$this->rule(['type' => RuleType::CASHBACK, 'cashbackBps' => 500, 'capPeriod' => CapPeriod::TRANSACTION, 'capCashback' => 20_000])]);
        $o = $this->option($this->engine()->compare($this->ctx(amount: 1_000_000), [$card], [], $this->now), 1);
        $this->assertSame(20_000, $o->cashbackPaise);
    }

    public function test_instant_discount_offer_with_max_benefit(): void
    {
        $card = $this->card(1, [$this->rule()]);
        $offer = $this->offer(['max' => 75_000]);
        $o = $this->option($this->engine()->compare($this->ctx(merchant: self::MERCHANT_A), [$card], [$offer], $this->now), 1);
        $this->assertSame(75_000, $o->instantDiscountPaise);
        $this->assertSame(75_000 + 3300, $o->effectiveBenefitPaise);
    }

    public function test_expired_offer_is_rejected_with_reason(): void
    {
        $card = $this->card(1, [$this->rule()]);
        $offer = $this->offer(['ends' => new DateTimeImmutable('2026-11-30 23:59:59')]);
        $o = $this->option($this->engine()->compare($this->ctx(merchant: self::MERCHANT_A), [$card], [$offer], $this->now), 1);
        $this->assertSame(0, $o->instantDiscountPaise);
        $this->assertStringContainsString('ended', $o->rejectedOffers[0]['reason']);
    }

    public function test_offer_minimum_spend_and_network_restriction(): void
    {
        $card = $this->card(1, [$this->rule()], o: ['network' => 'rupay']);
        $offers = [$this->offer(['id' => 1, 'min' => 2_000_000]), $this->offer(['id' => 2, 'networks' => ['visa']])];
        $o = $this->option($this->engine()->compare($this->ctx(merchant: self::MERCHANT_A), [$card], $offers, $this->now), 1);
        $this->assertSame(0, $o->instantDiscountPaise);
        $reasons = array_column($o->rejectedOffers, 'reason');
        $this->assertStringContainsString('minimum spend', implode(' ', $reasons));
        $this->assertStringContainsString('RUPAY', implode(' ', $reasons));
    }

    public function test_non_stackable_offers_pick_best_single_offer(): void
    {
        $card = $this->card(1, [$this->rule()]);
        $offers = [$this->offer(['id' => 1, 'bps' => 500]), $this->offer(['id' => 2, 'bps' => 1000])];
        $o = $this->option($this->engine()->compare($this->ctx(merchant: self::MERCHANT_A), [$card], $offers, $this->now), 1);
        $this->assertSame(100_000, $o->instantDiscountPaise);
        $this->assertCount(1, $o->appliedOffers);
        $this->assertSame(2, $o->appliedOffers[0]['id']);
    }

    public function test_offer_not_stackable_with_rewards_takes_better_of_two(): void
    {
        $card = $this->card(1, [$this->rule()]);
        $offer = $this->offer(['bps' => 10, 'stack' => false]); // ₹10 vs ₹33 rewards
        $o = $this->option($this->engine()->compare($this->ctx(merchant: self::MERCHANT_A), [$card], [$offer], $this->now), 1);
        $this->assertSame(3300, $o->effectiveBenefitPaise);
        $this->assertSame(0, $o->instantDiscountPaise);
    }

    public function test_unknown_stacking_is_conservative_and_partial(): void
    {
        $card = $this->card(1, [$this->rule()]);
        $offer = $this->offer(['stack' => null, 'max' => 50_000]);
        $o = $this->option($this->engine()->compare($this->ctx(merchant: self::MERCHANT_A), [$card], [$offer], $this->now), 1);
        $this->assertSame(50_000, $o->effectiveBenefitPaise);
        $this->assertSame(OptionResult::PARTIAL, $o->completeness);
    }

    public function test_unverified_admin_offer_is_not_applied_but_user_offer_is_partial(): void
    {
        $card = $this->card(1, [$this->rule()]);
        $unverified = $this->option($this->engine()->compare($this->ctx(merchant: self::MERCHANT_A), [$card], [$this->offer(['verified' => null])], $this->now), 1);
        $this->assertSame(0, $unverified->instantDiscountPaise);

        $user = $this->option($this->engine()->compare($this->ctx(merchant: self::MERCHANT_A), [$card], [$this->offer(['verified' => null, 'user' => true, 'max' => 1000])], $this->now), 1);
        $this->assertSame(1000, $user->instantDiscountPaise);
        $this->assertSame(OptionResult::PARTIAL, $user->completeness);
    }

    public function test_stale_rule_warns_and_too_stale_rule_is_not_used(): void
    {
        $stale = $this->card(1, [$this->rule(['verified' => new DateTimeImmutable('2026-06-01')])]);
        $o = $this->option($this->engine()->compare($this->ctx(), [$stale], [], $this->now), 1);
        $this->assertSame(132, $o->pointsEarned);
        $this->assertSame(OptionResult::PARTIAL, $o->completeness);

        $tooOld = $this->card(2, [$this->rule(['verified' => new DateTimeImmutable('2025-06-01')])]);
        $o2 = $this->option($this->engine()->compare($this->ctx(), [$tooOld], [], $this->now), 2);
        $this->assertSame(OptionResult::STATUS_CANNOT_DETERMINE, $o2->status);
    }

    public function test_expired_rule_is_not_used(): void
    {
        $card = $this->card(1, [$this->rule(['to' => new DateTimeImmutable('2026-10-31')])]);
        $o = $this->option($this->engine()->compare($this->ctx(), [$card], [], $this->now), 1);
        $this->assertSame(OptionResult::STATUS_CANNOT_DETERMINE, $o->status);
    }

    public function test_unknown_point_value_leaves_card_unranked(): void
    {
        $card = $this->card(1, [$this->rule()], null);
        $r = $this->engine()->compare($this->ctx(), [$card], [], $this->now);
        $o = $this->option($r, 1);
        $this->assertSame(132, $o->pointsEarned);
        $this->assertNull($o->effectiveBenefitPaise);
        $this->assertSame(ComparisonResult::DECISION_CANNOT_DETERMINE, $r->decision);
    }

    public function test_international_forex_markup_is_subtracted_and_unknown_markup_blocks_total(): void
    {
        $card = $this->card(1, [$this->rule()], o: ['forex' => 350]);
        $o = $this->option($this->engine()->compare($this->ctx(intl: true), [$card], [], $this->now), 1);
        $this->assertSame(35_000, $o->feesPaise);
        $this->assertSame(3300 - 35_000, $o->effectiveBenefitPaise);

        $unknown = $this->option($this->engine()->compare($this->ctx(intl: true), [$this->card(2, [$this->rule()])], [], $this->now), 2);
        $this->assertNull($unknown->effectiveBenefitPaise);
    }

    public function test_close_call_is_tentative(): void
    {
        $a = $this->card(1, [$this->rule(['type' => RuleType::CASHBACK, 'cashbackBps' => 100])]);
        $b = $this->card(2, [$this->rule(['type' => RuleType::CASHBACK, 'cashbackBps' => 101])]);
        $r = $this->engine()->compare($this->ctx(), [$a, $b], [], $this->now);
        $this->assertSame(ComparisonResult::DECISION_TENTATIVE, $r->decision);
        $this->assertSame(2, $r->best->card->cardProductId);
    }

    public function test_rounding_is_conservative_for_benefits(): void
    {
        // ₹99.99 at 1.5% = 149.985 paise => 149 paise (floor)
        $card = $this->card(1, [$this->rule(['type' => RuleType::CASHBACK, 'cashbackBps' => 150])]);
        $o = $this->option($this->engine()->compare($this->ctx(amount: 9_999), [$card], [], $this->now), 1);
        $this->assertSame(149, $o->cashbackPaise);
        // 0.3 paise per point x 7 points = 2.1 => 2 paise
        $card2 = $this->card(2, [$this->rule(['earnPoints' => 7, 'perSpendPaise' => 10_000])], '0.3');
        $o2 = $this->option($this->engine()->compare($this->ctx(amount: 10_000), [$card2], [], $this->now), 2);
        $this->assertSame(2, $o2->pointsValuePaise);
    }

    public function test_invalid_input_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->engine()->compare($this->ctx(amount: 0), [], [], $this->now);
    }

    public function test_unknown_category_downgrades_when_category_rules_exist(): void
    {
        $card = $this->card(1, [$this->rule(), $this->rule(['type' => RuleType::ACCELERATED_EARN, 'categoryId' => self::DINING, 'earnPoints' => 10])]);
        $o = $this->option($this->engine()->compare($this->ctx(category: null), [$card], [], $this->now), 1);
        $this->assertSame(132, $o->pointsEarned);
        $this->assertSame(OptionResult::PARTIAL, $o->completeness);
    }

    public function test_result_is_deterministic_and_serialisable(): void
    {
        $cards = [$this->card(1, [$this->rule()]), $this->card(2, [$this->rule(['type' => RuleType::CASHBACK, 'cashbackBps' => 100])])];
        $a = $this->engine()->compare($this->ctx(), $cards, [], $this->now)->toArray();
        $b = $this->engine()->compare($this->ctx(), array_reverse($cards), [], $this->now)->toArray();
        $this->assertSame(json_encode($a), json_encode($b));
        $this->assertArrayHasKey('breakdown', $a['options'][0]);
    }
}
