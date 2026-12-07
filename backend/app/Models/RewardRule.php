<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['card_product_id', 'name'])]
class RewardRule extends Model
{
    public function cardProduct(): BelongsTo
    {
        return $this->belongsTo(CardProduct::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(RewardRuleVersion::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by_admin_id');
    }

    public function publishedVersion(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(RewardRuleVersion::class)->where('status', RewardRuleVersion::STATUS_PUBLISHED);
    }

    public function latestVersion(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(RewardRuleVersion::class)->latestOfMany('version');
    }
}
