<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'type', 'issuer_id', 'website_url', 'reference_value_paise', 'value_basis', 'value_source_url', 'value_verified_at', 'expiry_policy', 'is_active', 'is_demo'])]
class RewardProgramme extends Model
{
    protected function casts(): array
    {
        return [
            'value_verified_at' => 'datetime',
            'is_active' => 'boolean',
            'is_demo' => 'boolean',
        ];
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(Issuer::class);
    }

    public function cardProducts(): HasMany
    {
        return $this->hasMany(CardProduct::class);
    }

    public function transfersOut(): HasMany
    {
        return $this->hasMany(TransferRule::class, 'from_programme_id');
    }

    public function transfersIn(): HasMany
    {
        return $this->hasMany(TransferRule::class, 'to_programme_id');
    }

    public const TYPES = ['card', 'airline', 'hotel', 'other'];
}
