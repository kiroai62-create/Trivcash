<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['amount_paise', 'spending_category_id', 'merchant_id', 'payment_method', 'decision', 'best_card_product_id', 'engine_version', 'result'])]
class PurchaseComparison extends Model
{
    protected function casts(): array
    {
        return [
            'result' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(SpendingCategory::class, 'spending_category_id');
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function bestCard(): BelongsTo
    {
        return $this->belongsTo(CardProduct::class, 'best_card_product_id');
    }
}
