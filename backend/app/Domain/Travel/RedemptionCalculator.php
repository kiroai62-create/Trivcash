<?php

declare(strict_types=1);

namespace App\Domain\Travel;

use App\Domain\Support\Decimal;
use App\Domain\Support\Money;

/**
 * Compares paying cash with redeeming points for the same booking.
 *
 * Output separates: cash out of pocket, points consumed, implied value per
 * point, estimated benefit, the points' alternative value and rewards forgone.
 * Nothing here is a guarantee: award availability, taxes and transfer
 * timings are supplied by the user unless a live integration is connected.
 */
final class RedemptionCalculator
{
    public const VERSION = '1.0.0';

    /** Within this many paise of each other, call it close. */
    private const CLOSE_CALL_PAISE = 50000;

    /** @return array<string,mixed> */
    public function calculate(RedemptionInput $in): array
    {
        $warnings = [];
        $assumptions = [];
        $missing = [];

        $transferFee = 0;
        $sourceToTransfer = null;
        $targetFromBalance = null;
        $targetShortfall = null;
        $sourceShortfall = null;
        $transferredTarget = 0;

        // 1. How many target points must come from a transfer?
        if ($in->targetBalance === null) {
            $missing[] = 'Your current balance in the airline or hotel programme';
        } else {
            $targetFromBalance = min($in->targetBalance, $in->pointsRequired);
            $targetShortfall = max(0, $in->pointsRequired - $in->targetBalance);
        }

        $transferSummary = null;
        if ($in->transfer !== null) {
            $t = $in->transfer;
            $needFromTransfer = $targetShortfall ?? $in->pointsRequired;
            $sourceToTransfer = $t->sourceNeededFor($needFromTransfer);
            $transferredTarget = $t->targetFor($sourceToTransfer);

            if ($t->feePaise === null) {
                $missing[] = 'Transfer fee for '.$t->fromProgramme.' → '.$t->toProgramme;
                $transferFee = null;
            } else {
                $transferFee = $sourceToTransfer > 0 ? $t->feePaise : 0;
            }

            if ($in->sourceBalance === null) {
                $missing[] = 'Your '.$t->fromProgramme.' balance';
            } else {
                $sourceShortfall = max(0, $sourceToTransfer - $in->sourceBalance);
            }

            if ($sourceToTransfer > 0) {
                $warnings[] = 'Points transfers are usually irreversible. Confirm award availability with the airline or hotel before transferring.';
                if ($t->minimumSourcePoints > 0) {
                    $assumptions[] = 'Minimum transfer is '.Money::formatPoints($t->minimumSourcePoints).' '.$t->fromProgramme.' points.';
                }
                if ($t->sourceMultiple > 1) {
                    $assumptions[] = 'Transfers must be in multiples of '.Money::formatPoints($t->sourceMultiple).' points.';
                }
                if ($t->maxSourcePointsPerPeriod !== null) {
                    $warnings[] = 'This transfer route is limited to '.Money::formatPoints($t->maxSourcePointsPerPeriod).' points per '.($t->limitPeriod ?? 'period').'.';
                    if ($sourceToTransfer > $t->maxSourcePointsPerPeriod) {
                        $warnings[] = 'The transfer needed exceeds that limit.';
                    }
                }
                if ($transferredTarget > $needFromTransfer) {
                    $assumptions[] = 'Because of transfer minimums or multiples you would receive '.Money::formatPoints($transferredTarget - $needFromTransfer).' more points than needed.';
                }
            }
            $transferSummary = [
                'from_programme' => $t->fromProgramme,
                'to_programme' => $t->toProgramme,
                'ratio' => $t->ratioLabel(),
                'minimum_source_points' => $t->minimumSourcePoints,
                'source_multiple' => $t->sourceMultiple,
                'fee_paise' => $t->feePaise,
                'estimated_time' => $t->estimatedTime,
                'irreversible' => $t->irreversible,
                'source_url' => $t->sourceUrl,
                'last_verified_at' => $t->lastVerifiedAt?->format(DATE_ATOM),
                'source_points_to_transfer' => $sourceToTransfer,
                'target_points_received' => $transferredTarget,
            ];
            if ($t->estimatedTime === null) {
                $missing[] = 'Estimated transfer time';
            }
        } elseif ($targetShortfall !== null && $targetShortfall > 0) {
            $warnings[] = 'You are '.Money::formatPoints($targetShortfall).' points short and no transfer route was selected.';
        }

        // 2. Cash amounts.
        $pointsOutOfPocket = $transferFee === null ? null : $in->awardTaxesPaise + $transferFee;
        $cashSaved = $pointsOutOfPocket === null ? null : $in->cashPricePaise - $pointsOutOfPocket;

        if ($in->cashBookingRewardsPaise === null) {
            $missing[] = 'Rewards you would earn by paying cash (counted as zero)';
            $forgone = 0;
        } else {
            $forgone = $in->cashBookingRewardsPaise;
        }

        // 3. Implied value per point (paise, 2 dp).
        $impliedTarget = null;
        $impliedSource = null;
        if ($cashSaved !== null) {
            $net = $cashSaved - $forgone;
            $impliedTarget = Decimal::round(Decimal::div($net, $in->pointsRequired), 2);
            if ($in->transfer !== null && $sourceToTransfer > 0) {
                $sourceEquivalent = $sourceToTransfer + Decimal::ceilInt(Decimal::div(Decimal::mul($targetFromBalance ?? 0, $in->transfer->ratioFrom), $in->transfer->ratioTo));
                $impliedSource = Decimal::round(Decimal::div($net, $sourceEquivalent), 2);
            }
        }

        // 4. Alternative value of the points consumed.
        $altValue = null;
        $altParts = [];
        $altKnown = true;
        $targetPointsFromOwnBalance = $targetFromBalance ?? ($in->transfer ? 0 : $in->pointsRequired);
        if ($targetPointsFromOwnBalance > 0) {
            if ($in->targetPointAltValuePaise === null) {
                $altKnown = false;
                $missing[] = 'What your airline/hotel points are worth if used another way';
            } else {
                $altParts[] = Decimal::floorInt(Decimal::mul($targetPointsFromOwnBalance, $in->targetPointAltValuePaise));
            }
        }
        if ($sourceToTransfer) {
            if ($in->sourcePointAltValuePaise === null) {
                $altKnown = false;
                $missing[] = 'What your card points are worth if redeemed another way';
            } else {
                $altParts[] = Decimal::floorInt(Decimal::mul($sourceToTransfer, $in->sourcePointAltValuePaise));
            }
        }
        if ($altKnown) {
            $altValue = array_sum($altParts);
        }

        // 5. Estimated benefit of using points instead of cash.
        $benefit = ($cashSaved === null || $altValue === null) ? null : $cashSaved - $forgone - $altValue;

        if ($cashSaved !== null && $cashSaved <= 0) {
            $verdict = 'cash_looks_better';
            $warnings[] = 'Taxes and fees on the award are at least as high as the cash fare. Paying cash looks better.';
        } elseif ($benefit === null) {
            $verdict = 'cannot_determine';
        } elseif (abs($benefit) <= self::CLOSE_CALL_PAISE) {
            $verdict = 'close';
        } else {
            $verdict = $benefit > 0 ? 'points_look_better' : 'cash_looks_better';
        }

        $hasShortfall = ($in->transfer === null && ($targetShortfall ?? 0) > 0) || ($sourceShortfall ?? 0) > 0;
        if ($hasShortfall) {
            $warnings[] = 'You do not currently have enough points for this redemption.';
        }

        if ($in->dataSource !== RedemptionInput::SOURCE_LIVE) {
            $warnings[] = 'Fares, award prices and seat availability were entered manually and have not been checked live. Confirm them on the airline or hotel website before booking or transferring.';
        }
        $assumptions[] = 'Amounts are totals for '.$in->travellers.' traveller'.($in->travellers > 1 ? 's' : '').'.';
        $assumptions[] = 'Implied value is (cash price − taxes and fees − transfer fee − rewards forgone) ÷ points used. It is not guaranteed savings.';

        return [
            'calculator_version' => self::VERSION,
            'data_source' => $in->dataSource,
            'live_availability_connected' => $in->dataSource === RedemptionInput::SOURCE_LIVE,
            'travellers' => $in->travellers,
            'cash_option' => [
                'out_of_pocket_paise' => $in->cashPricePaise,
                'rewards_earned_paise' => $in->cashBookingRewardsPaise,
            ],
            'points_option' => [
                'points_required' => $in->pointsRequired,
                'taxes_and_fees_paise' => $in->awardTaxesPaise,
                'transfer_fee_paise' => $transferFee,
                'out_of_pocket_paise' => $pointsOutOfPocket,
                'target_points_from_balance' => $targetFromBalance,
                'source_points_to_transfer' => $sourceToTransfer,
            ],
            'transfer' => $transferSummary,
            'gap' => [
                'target_balance' => $in->targetBalance,
                'target_shortfall' => $targetShortfall,
                'source_balance' => $in->sourceBalance,
                'source_shortfall' => $sourceShortfall,
                'has_shortfall' => $hasShortfall,
            ],
            'cash_saved_paise' => $cashSaved,
            'rewards_forgone_paise' => $forgone,
            'implied_value_paise_per_point' => $impliedTarget,
            'implied_value_paise_per_source_point' => $impliedSource,
            'points_alternative_value_paise' => $altValue,
            'estimated_benefit_paise' => $benefit,
            'verdict' => $verdict,
            'warnings' => array_values(array_unique($warnings)),
            'assumptions' => array_values(array_unique($assumptions)),
            'missing_data' => array_values(array_unique($missing)),
        ];
    }
}
