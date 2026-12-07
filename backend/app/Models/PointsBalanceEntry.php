<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['loyalty_account_id', 'user_id', 'balance_after', 'delta', 'source', 'note', 'recorded_on'])]
class PointsBalanceEntry extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'recorded_on' => 'date',
            'created_at' => 'datetime',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(LoyaltyAccount::class, 'loyalty_account_id');
    }
}
