<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['title', 'destination', 'target_date', 'target_programme_id', 'target_points', 'notes', 'reminder_enabled', 'status'])]
class TravelGoal extends Model
{
    protected function casts(): array
    {
        return [
            'target_date' => 'date',
            'reminder_enabled' => 'boolean',
            'target_points' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function targetProgramme(): BelongsTo
    {
        return $this->belongsTo(RewardProgramme::class, 'target_programme_id');
    }

    public function loyaltyAccounts(): BelongsToMany
    {
        return $this->belongsToMany(LoyaltyAccount::class, 'travel_goal_loyalty_account');
    }
}
