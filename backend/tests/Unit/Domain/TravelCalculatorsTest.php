<?php

namespace Tests\Unit\Domain;

use App\Domain\Support\Decimal;
use App\Domain\Support\Money;
use App\Domain\Travel\GoalProgressCalculator;
use App\Domain\Travel\RedemptionCalculator;
use App\Domain\Travel\RedemptionInput;
use App\Domain\Travel\TransferRuleData;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class TravelCalculatorsTest extends TestCase
{
    private function transfer(array $o = []): TransferRuleData
    {
        return new TransferRuleData(
            id: 1,
            fromProgramme: 'Demo Card Points',
            toProgramme: 'Demo Air Miles',
            ratioFrom: $o['from'] ?? 2,
            ratioTo: $o['to'] ?? 1,
            minimumSourcePoints: $o['min'] ?? 0,
            sourceMultiple: $o['multiple'] ?? 1,
            feePaise: array_key_exists('fee', $o) ? $o['fee'] : 0,
            estimatedTime: $o['time'] ?? '2–3 working days',
        );
    }

    public function test_transfer_math_respects_ratio_minimum_and_multiple(): void
    {
        $t = $this->transfer(['from' => 2, 'to' => 1, 'min' => 1000, 'multiple' => 500]);
        $this->assertSame(0, $t->targetFor(999));
        $this->assertSame(500, $t->targetFor(1000));
        $this->assertSame(500, $t->targetFor(1499));
        $this->assertSame(1000, $t->sourceNeededFor(1));
        $this->assertSame(2500, $t->sourceNeededFor(1250));
        $this->assertSame(3000, $t->sourceNeededFor(1251));
    }

    public function test_transfer_with_non_integer_ratio(): void
    {
        $t = $this->transfer(['from' => 3, 'to' => 2]);
        $this->assertSame(666, $t->targetFor(1000));
        $this->assertSame(1500, $t->sourceNeededFor(1000));
        $this->assertGreaterThanOrEqual(1001, $t->targetFor($t->sourceNeededFor(1001)));
    }

    public function test_cash_vs_points_basic_without_transfer(): void
    {
        // Cash ₹20,000; 15,000 miles + ₹1,500 taxes; user has 20,000 miles.
        $r = (new RedemptionCalculator)->calculate(new RedemptionInput(
            cashPricePaise: 2_000_000, pointsRequired: 15_000, awardTaxesPaise: 150_000,
            targetBalance: 20_000, cashBookingRewardsPaise: 20_000, targetPointAltValuePaise: '50',
        ));
        $this->assertSame(150_000, $r['points_option']['out_of_pocket_paise']);
        $this->assertSame(1_850_000, $r['cash_saved_paise']);
        // (1,850,000 - 20,000) / 15,000 = 122.00 paise per mile
        $this->assertSame('122.00', $r['implied_value_paise_per_point']);
        $this->assertSame(750_000, $r['points_alternative_value_paise']);
        $this->assertSame(1_850_000 - 20_000 - 750_000, $r['estimated_benefit_paise']);
        $this->assertSame('points_look_better', $r['verdict']);
        $this->assertFalse($r['gap']['has_shortfall']);
        $this->assertFalse($r['live_availability_connected']);
    }

    public function test_transfer_fee_and_shortfall(): void
    {
        $r = (new RedemptionCalculator)->calculate(new RedemptionInput(
            cashPricePaise: 3_000_000, pointsRequired: 20_000, awardTaxesPaise: 200_000,
            targetBalance: 5_000, transfer: $this->transfer(['fee' => 29_500, 'multiple' => 1000]), sourceBalance: 20_000,
        ));
        // Need 15,000 miles => 30,000 card points; user has 20,000 => short 10,000
        $this->assertSame(30_000, $r['points_option']['source_points_to_transfer']);
        $this->assertSame(10_000, $r['gap']['source_shortfall']);
        $this->assertTrue($r['gap']['has_shortfall']);
        $this->assertSame(229_500, $r['points_option']['out_of_pocket_paise']);
        $this->assertStringContainsString('irreversible', implode(' ', $r['warnings']));
        $this->assertSame('cannot_determine', $r['verdict']);
    }

    public function test_unknown_transfer_fee_prevents_totals(): void
    {
        $r = (new RedemptionCalculator)->calculate(new RedemptionInput(
            cashPricePaise: 1_000_000, pointsRequired: 10_000, awardTaxesPaise: 0,
            targetBalance: 0, transfer: $this->transfer(['fee' => null]), sourceBalance: 50_000,
        ));
        $this->assertNull($r['cash_saved_paise']);
        $this->assertNull($r['implied_value_paise_per_point']);
        $this->assertSame('cannot_determine', $r['verdict']);
    }

    public function test_taxes_higher_than_cash_means_cash_is_better(): void
    {
        $r = (new RedemptionCalculator)->calculate(new RedemptionInput(
            cashPricePaise: 500_000, pointsRequired: 10_000, awardTaxesPaise: 600_000, targetBalance: 10_000,
        ));
        $this->assertSame('cash_looks_better', $r['verdict']);
        $this->assertSame('-10.00', $r['implied_value_paise_per_point']);
    }

    public function test_invalid_redemption_input(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new RedemptionInput(cashPricePaise: 1000, pointsRequired: 0, awardTaxesPaise: 0);
    }

    public function test_goal_progress_with_transfers_and_missing_data(): void
    {
        $now = new DateTimeImmutable('2026-12-01');
        $r = (new GoalProgressCalculator)->calculate(30_000, 'Demo Air Miles',
            ['name' => 'Demo Air Miles', 'balance' => 10_000, 'source' => 'manual', 'as_of' => new DateTimeImmutable('2026-11-28')],
            [
                ['name' => 'Demo Card Points', 'balance' => 15_000, 'source' => 'manual', 'as_of' => new DateTimeImmutable('2026-09-01'), 'transfer' => $this->transfer()],
                ['name' => 'Other Points', 'balance' => null, 'source' => 'manual', 'as_of' => null, 'transfer' => $this->transfer()],
                ['name' => 'No Route Points', 'balance' => 99_999, 'source' => 'manual', 'as_of' => null, 'transfer' => null],
            ], $now);
        $this->assertSame(17_500, $r['available_points']);
        $this->assertSame(58, $r['progress_percent']);
        $this->assertSame(12_500, $r['missing_points']);
        $this->assertNotEmpty($r['missing_data']);
        $this->assertStringContainsString('91 days ago', implode(' ', $r['warnings']));
        $this->assertStringContainsString('no known transfer route', implode(' ', $r['warnings']));
    }

    public function test_money_parsing_and_indian_formatting(): void
    {
        $this->assertSame(149950, Money::parseRupees('1,499.50'));
        $this->assertSame(100, Money::parseRupees('1'));
        $this->assertNull(Money::parseRupees('1.234'));
        $this->assertNull(Money::parseRupees('-5'));
        $this->assertNull(Money::parseRupees('abc'));
        $this->assertSame('₹12,34,567.89', Money::format(123456789));
        $this->assertSame('₹999.00', Money::format(99900));
        $this->assertSame('-₹1,000.50', Money::format(-100050));
    }

    public function test_decimal_rounding(): void
    {
        $this->assertSame('1.24', Decimal::round('1.235', 2));
        $this->assertSame('-1.24', Decimal::round('-1.235', 2));
        $this->assertSame('0.00', Decimal::round('-0.001', 2));
        $this->assertSame(2, Decimal::floorInt('2.9'));
        $this->assertSame(-3, Decimal::floorInt('-2.1'));
        $this->assertSame(3, Decimal::ceilInt('2.1'));
        $this->assertSame(2, Decimal::ceilInt('2.0'));
    }
}
