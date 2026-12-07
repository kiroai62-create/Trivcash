<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['label', 'description', 'sort'])]
class OfferCondition extends Model
{
    public $timestamps = false;

    public function offer(): BelongsTo
    {
        return $this->belongsTo(Offer::class);
    }
}
