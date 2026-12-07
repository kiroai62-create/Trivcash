<?php

declare(strict_types=1);

namespace App\Domain\Travel;

use App\Domain\Support\Money;
use DateTimeImmutable;

/**
 * Progress towards a travel goal expressed in a target programme's points.
 */
final class GoalProgressCalculator
{
    public const BALANCE_STALE_DAYS = 30;

    /**
     * @param  array{name:string,balance:int|null,source:string,as_of:?DateTimeImmutable}|null  $direct
     *                                                                                                   Balance already in the target programme
     * @param  list<array{name:string,balance:int|null,source:string,as_of:?DateTimeImmutable,transfer:?TransferRuleData}>  $contributors
     * @return array<string,mixed>
     */
    public function calculate(int $targetPoints, string $targetProgramme, ?array $direct, array $contributors, DateTimeImmutable $now): array
    {
        if ($targetPoints <= 0) {
            throw new \InvalidArgumentException('Target points must be greater than zero.');
        }

        $rows = [];
        $assumptions = [];
        $warnings = [];
        $missing = [];
        $total = 0;

        if ($direct !== null) {
            if ($direct['balance'] === null) {
                $missing[] = "Your {$direct['name']} balance";
            } else {
                $total += $direct['balance'];
                $this->checkFreshness($direct, $now, $warnings);
            }
            $rows[] = [
                'programme' => $direct['name'],
                'balance' => $direct['balance'],
                'balance_source' => $direct['source'],
                'balance_as_of' => $direct['as_of']?->format('Y-m-d'),
                'ratio' => null,
                'counts_as' => $direct['balance'],
            ];
        }

        foreach ($contributors as $c) {
            $transfer = $c['transfer'] ?? null;
            $countsAs = null;
            if ($transfer === null) {
                $warnings[] = "{$c['name']} has no known transfer route to {$targetProgramme}, so it is not counted.";
            } elseif ($c['balance'] === null) {
                $missing[] = "Your {$c['name']} balance";
            } else {
                $countsAs = $transfer->targetFor($c['balance']);
                $total += $countsAs;
                $this->checkFreshness($c, $now, $warnings);
                if ($c['balance'] > 0 && $countsAs === 0 && $transfer->minimumSourcePoints > 0) {
                    $warnings[] = "Your {$c['name']} balance is below the minimum transfer of ".Money::formatPoints($transfer->minimumSourcePoints).' points.';
                }
                if ($transfer->feePaise === null) {
                    $missing[] = "Transfer fee from {$c['name']}";
                } elseif ($transfer->feePaise > 0) {
                    $assumptions[] = "Transferring from {$c['name']} costs ".Money::format($transfer->feePaise).'.';
                }
            }
            $rows[] = [
                'programme' => $c['name'],
                'balance' => $c['balance'],
                'balance_source' => $c['source'],
                'balance_as_of' => $c['as_of']?->format('Y-m-d'),
                'ratio' => $transfer?->ratioLabel(),
                'counts_as' => $countsAs,
            ];
        }

        $counted = min($total, $targetPoints);
        $assumptions[] = 'Balances are the latest values you entered unless marked as verified by a connected source.';
        $assumptions[] = 'Converted points assume today\'s transfer ratios, which can change.';

        return [
            'target_points' => $targetPoints,
            'target_programme' => $targetProgramme,
            'available_points' => $total,
            'progress_points' => $counted,
            'progress_percent' => intdiv($counted * 100, $targetPoints),
            'missing_points' => max(0, $targetPoints - $total),
            'reached' => $total >= $targetPoints,
            'sources' => $rows,
            'assumptions' => $assumptions,
            'warnings' => array_values(array_unique($warnings)),
            'missing_data' => array_values(array_unique($missing)),
        ];
    }

    /** @param array{name:string,source:string,as_of:?DateTimeImmutable} $row */
    private function checkFreshness(array $row, DateTimeImmutable $now, array &$warnings): void
    {
        if ($row['as_of'] === null) {
            $warnings[] = "The date of your {$row['name']} balance is unknown.";

            return;
        }
        $age = (int) $row['as_of']->diff($now)->days;
        if ($age > self::BALANCE_STALE_DAYS) {
            $warnings[] = "Your {$row['name']} balance was last updated {$age} days ago.";
        }
    }
}
