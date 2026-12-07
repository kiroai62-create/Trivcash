<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['reward_programme_id', 'user_card_id', 'label', 'balance_points', 'balance_source', 'balance_as_of', 'expiring_points', 'expiry_date', 'expiry_reminder'])]
class LoyaltyAccount extends Model
{
    protected function casts(): array
    {
        return [
            'balance_as_of' => 'date',
            'expiry_date' => 'date',
            'expiry_reminder' => 'boolean',
            'balance_points' => 'integer',
            'expiring_points' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function programme(): BelongsTo
    {
        return $this->belongsTo(RewardProgramme::class, 'reward_programme_id');
    }

    public function userCard(): BelongsTo
    {
        return $this->belongsTo(UserCard::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(PointsBalanceEntry::class);
    }

    public const SOURCE_MANUAL = 'manual';

    public const SOURCE_CONNECTED = 'connected';

    public const SOURCE_ESTIMATED = 'estimated';

    public const STALE_DAYS = 30;

    public function isStale(): bool
    {
        return $this->balance_as_of === null || $this->balance_as_of->diffInDays(now()) > self::STALE_DAYS;
    }

    /** Label shown next to every balance so manual entries are never mistaken for bank-verified ones. */
    public function freshnessLabel(): string
    {
        if ($this->balance_points === null) {
            return 'unavailable';
        }
        if ($this->isStale()) {
            return 'stale';
        }

        return $this->balance_source;
    }
}
