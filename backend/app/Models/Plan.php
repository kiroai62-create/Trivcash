<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code', 'name', 'description', 'interval', 'price_paise', 'currency', 'tax_bps', 'price_includes_tax',
    'trial_days', 'is_default', 'is_public', 'is_purchasable', 'provider_plan_id', 'sort',
])]
class Plan extends Model
{
    protected function casts(): array
    {
        return [
            'price_paise' => 'integer',
            'tax_bps' => 'integer',
            'price_includes_tax' => 'boolean',
            'is_default' => 'boolean',
            'is_public' => 'boolean',
            'is_purchasable' => 'boolean',
        ];
    }

    public function entitlements(): HasMany
    {
        return $this->hasMany(PlanEntitlement::class);
    }

    public function isFree(): bool
    {
        return $this->interval === 'none';
    }

    /** A plan can only be bought when an admin has priced it, set tax and marked it purchasable. */
    public function isReadyForSale(): bool
    {
        return ! $this->isFree() && $this->is_purchasable && $this->price_paise !== null && $this->price_paise > 0 && $this->tax_bps !== null;
    }

    /** @return array{base:int,tax:int,total:int}|null */
    public function priceBreakdown(): ?array
    {
        if ($this->price_paise === null || $this->tax_bps === null) {
            return null;
        }
        if ($this->price_includes_tax) {
            $base = intdiv($this->price_paise * 10000, 10000 + $this->tax_bps);

            return ['base' => $base, 'tax' => $this->price_paise - $base, 'total' => $this->price_paise];
        }
        $tax = intdiv($this->price_paise * $this->tax_bps + 5000, 10000);

        return ['base' => $this->price_paise, 'tax' => $tax, 'total' => $this->price_paise + $tax];
    }
}
