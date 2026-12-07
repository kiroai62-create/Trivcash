<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['key', 'name'])]
class CardNetwork extends Model
{
    public function cardProducts(): HasMany
    {
        return $this->hasMany(CardProduct::class);
    }
}
