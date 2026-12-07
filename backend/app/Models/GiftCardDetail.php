<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['brand', 'usable_at', 'restrictions', 'validity', 'refund_policy', 'important_conditions', 'provider_key', 'purchasable'])]
class GiftCardDetail extends Model
{
    protected function casts(): array
    {
        return [
            'purchasable' => 'boolean',
        ];
    }

    public function offer(): BelongsTo
    {
        return $this->belongsTo(Offer::class);
    }
}
