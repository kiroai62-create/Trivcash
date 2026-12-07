<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['title', 'merchant_id', 'card_product_id', 'benefit_kind', 'discount_bps', 'flat_benefit_paise', 'max_benefit_paise', 'min_spend_paise', 'ends_on', 'stackable_with_rewards'])]
class UserOffer extends Model
{
    protected function casts(): array
    {
        return [
            'ends_on' => 'date',
            'stackable_with_rewards' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function cardProduct(): BelongsTo
    {
        return $this->belongsTo(CardProduct::class);
    }
}
