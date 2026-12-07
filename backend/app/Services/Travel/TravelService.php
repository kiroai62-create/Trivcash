<?php

namespace App\Services\Travel;

use App\Domain\Travel\GoalProgressCalculator;
use App\Domain\Travel\RedemptionCalculator;
use App\Domain\Travel\RedemptionInput;
use App\Models\LoyaltyAccount;
use App\Models\RewardProgramme;
use App\Models\TransferRule;
use App\Models\TravelCalculation;
use App\Models\TravelGoal;
use App\Models\User;
use DateTimeImmutable;
use Illuminate\Validation\ValidationException;

class TravelService
{
    /**
     * @param  array<string,mixed>  $input  Validated request data (amounts already in paise)
     * @return array{result: array<string,mixed>, calculation: ?TravelCalculation}
     */
    public function calculate(User $user, array $input, bool $save = true): array
    {
        $transfer = null;
        $sourceBalance = $input['source_balance'] ?? null;
        $targetBalance = $input['target_balance'] ?? null;

        if (! empty($input['transfer_rule_id'])) {
            $transfer = TransferRule::active()->with('fromProgramme', 'toProgramme')->find($input['transfer_rule_id']);
            if (! $transfer) {
                throw ValidationException::withMessages(['transfer_rule_id' => 'That transfer route is not available.']);
            }
            if (! empty($input['target_programme_id']) && (int) $input['target_programme_id'] !== $transfer->to_programme_id) {
                throw ValidationException::withMessages(['transfer_rule_id' => 'That transfer route does not go to the selected programme.']);
            }
            if ($sourceBalance === null && ! empty($input['use_saved_balances'])) {
                $sourceBalance = $this->savedBalance($user, $transfer->from_programme_id);
            }
        }
        if ($targetBalance === null && ! empty($input['use_saved_balances']) && ! empty($input['target_programme_id'])) {
            $targetBalance = $this->savedBalance($user, (int) $input['target_programme_id']);
        }

        $result = (new RedemptionCalculator)->calculate(new RedemptionInput(
            cashPricePaise: (int) $input['cash_price_paise'],
            pointsRequired: (int) $input['points_required'],
            awardTaxesPaise: (int) ($input['taxes_paise'] ?? 0),
            targetBalance: $targetBalance,
            transfer: $transfer?->toData(),
            sourceBalance: $sourceBalance,
            cashBookingRewardsPaise: $input['cash_rewards_paise'] ?? null,
            targetPointAltValuePaise: isset($input['target_point_value_paise']) ? (string) $input['target_point_value_paise'] : null,
            sourcePointAltValuePaise: isset($input['source_point_value_paise']) ? (string) $input['source_point_value_paise'] : null,
            travellers: (int) ($input['travellers'] ?? 1),
        ));

        $programme = ! empty($input['target_programme_id']) ? RewardProgramme::find($input['target_programme_id']) : $transfer?->toProgramme;
        $result['programme_link'] = $programme?->website_url;
        $result['programme_name'] = $programme?->name;

        $calc = null;
        if ($save) {
            $calc = $user->travelCalculations()->create([
                'origin' => $input['origin'] ?? null,
                'destination' => $input['destination'] ?? null,
                'trip_type' => $input['trip_type'] ?? 'one_way',
                'depart_on' => $input['depart_on'] ?? null,
                'return_on' => $input['return_on'] ?? null,
                'travellers' => (int) ($input['travellers'] ?? 1),
                'cabin' => $input['cabin'] ?? null,
                'kind' => $input['kind'] ?? 'flight',
                'target_programme_id' => $programme?->id,
                'transfer_rule_id' => $transfer?->id,
                'inputs' => collect($input)->only([
                    'cash_price_paise', 'points_required', 'taxes_paise', 'target_balance', 'source_balance',
                    'cash_rewards_paise', 'target_point_value_paise', 'source_point_value_paise',
                ])->all(),
                'result' => $result,
                'verdict' => $result['verdict'],
            ]);
        }

        return ['result' => $result, 'calculation' => $calc];
    }

    public function goalProgress(TravelGoal $goal): array
    {
        $goal->loadMissing('targetProgramme', 'loyaltyAccounts.programme');
        $targetId = $goal->target_programme_id;
        $targetName = $goal->targetProgramme?->name ?? 'target programme';

        $direct = null;
        $contributors = [];
        foreach ($goal->loyaltyAccounts as $acct) {
            $row = [
                'name' => $acct->label ?: $acct->programme->name,
                'balance' => $acct->balance_points,
                'source' => $acct->freshnessLabel(),
                'as_of' => $acct->balance_as_of?->toDateTimeImmutable(),
            ];
            if ($acct->reward_programme_id === $targetId) {
                $direct = $direct === null ? $row : array_merge($direct, ['balance' => ($direct['balance'] ?? 0) + ($row['balance'] ?? 0)]);

                continue;
            }
            $transfer = $targetId ? TransferRule::active()->with('fromProgramme', 'toProgramme')
                ->where('from_programme_id', $acct->reward_programme_id)
                ->where('to_programme_id', $targetId)->first() : null;
            $contributors[] = $row + ['transfer' => $transfer?->toData()];
        }

        return (new GoalProgressCalculator)->calculate((int) $goal->target_points, $targetName, $direct, $contributors, new DateTimeImmutable);
    }

    private function savedBalance(User $user, int $programmeId): ?int
    {
        $accounts = LoyaltyAccount::where('user_id', $user->id)->where('reward_programme_id', $programmeId)->whereNotNull('balance_points')->get();

        return $accounts->isEmpty() ? null : (int) $accounts->sum('balance_points');
    }
}
