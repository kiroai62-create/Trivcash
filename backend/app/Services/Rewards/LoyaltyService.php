<?php

namespace App\Services\Rewards;

use App\Models\LoyaltyAccount;
use App\Models\PointsBalanceEntry;
use App\Models\User;
use App\Models\UserReminder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class LoyaltyService
{
    /** Create or update an account and append a balance history entry when the balance changes. */
    public function save(User $user, array $data, ?LoyaltyAccount $account = null): LoyaltyAccount
    {
        return DB::transaction(function () use ($user, $data, $account) {
            $account ??= new LoyaltyAccount;
            $previous = $account->exists ? $account->balance_points : null;

            $account->fill(Arr::except($data, ['note']));
            // Users can only enter manual balances. "connected" is reserved for verified integrations.
            $account->balance_source = LoyaltyAccount::SOURCE_MANUAL;
            $account->user_id = $user->id;
            if (array_key_exists('balance_points', $data) && $data['balance_points'] !== null && empty($data['balance_as_of'])) {
                $account->balance_as_of = now()->toDateString();
            }
            $account->save();

            if ($account->balance_points !== null && $account->balance_points !== $previous) {
                PointsBalanceEntry::create([
                    'loyalty_account_id' => $account->id,
                    'user_id' => $user->id,
                    'balance_after' => $account->balance_points,
                    'delta' => $previous === null ? null : $account->balance_points - $previous,
                    'source' => 'manual',
                    'note' => mb_substr((string) ($data['note'] ?? ''), 0, 255) ?: null,
                    'recorded_on' => $account->balance_as_of ?? now(),
                ]);
            }

            $this->syncExpiryReminder($user, $account);

            return $account;
        });
    }

    private function syncExpiryReminder(User $user, LoyaltyAccount $account): void
    {
        UserReminder::where('user_id', $user->id)->where('remindable_type', LoyaltyAccount::class)
            ->where('remindable_id', $account->id)->whereNull('sent_at')->delete();

        if ($account->expiry_reminder && $account->expiry_date && $account->expiry_date->isFuture()) {
            $remindOn = $account->expiry_date->copy()->subDays(14);
            $reminder = new UserReminder([
                'type' => 'points_expiry',
                'remindable_type' => LoyaltyAccount::class,
                'remindable_id' => $account->id,
                'title' => ($account->label ?: $account->programme->name).': points expire on '.$account->expiry_date->format('j M Y'),
                'remind_on' => $remindOn->isPast() ? now()->toDateString() : $remindOn->toDateString(),
            ]);
            $reminder->user_id = $user->id;
            $reminder->save();
        }
    }
}
