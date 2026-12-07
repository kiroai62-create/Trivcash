<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['tag'])]
class CardProductTag extends Model
{
    public $timestamps = false;

    public function cardProduct(): BelongsTo
    {
        return $this->belongsTo(CardProduct::class);
    }

    public const TAGS = ['travel', 'lounge', 'dining', 'cashback', 'shopping', 'fuel', 'premium', 'lifetime_free'];
}
