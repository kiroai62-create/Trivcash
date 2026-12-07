<?php

namespace App\Models;

use Database\Factories\CardProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

#[Fillable([
    'issuer_id', 'card_network_id', 'reward_programme_id', 'name', 'slug', 'tier', 'joining_fee_paise',
    'annual_fee_paise', 'annual_fee_waiver', 'forex_markup_bps', 'lounge_access', 'benefits_summary',
    'eligibility', 'official_url', 'last_verified_at', 'status', 'is_demo',
])]
class CardProduct extends Model
{
    /** @use HasFactory<CardProductFactory> */
    use HasFactory;

    public const STATUSES = ['draft', 'published', 'discontinued'];

    protected function casts(): array
    {
        return [
            'last_verified_at' => 'datetime',
            'is_demo' => 'boolean',
            'joining_fee_paise' => 'integer',
            'annual_fee_paise' => 'integer',
            'forex_markup_bps' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(Issuer::class);
    }

    public function network(): BelongsTo
    {
        return $this->belongsTo(CardNetwork::class, 'card_network_id');
    }

    public function programme(): BelongsTo
    {
        return $this->belongsTo(RewardProgramme::class, 'reward_programme_id');
    }

    public function tags(): HasMany
    {
        return $this->hasMany(CardProductTag::class);
    }

    public function rules(): HasMany
    {
        return $this->hasMany(RewardRule::class);
    }

    public function placements(): HasMany
    {
        return $this->hasMany(CardProductPlacement::class);
    }

    public function offers(): BelongsToMany
    {
        return $this->belongsToMany(Offer::class);
    }

    /** Only published rule versions are visible to customers. */
    public function publishedRuleVersions(): HasManyThrough
    {
        return $this->hasManyThrough(RewardRuleVersion::class, RewardRule::class)
            ->where('reward_rule_versions.status', RewardRuleVersion::STATUS_PUBLISHED);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public function activePlacement(): ?CardProductPlacement
    {
        return $this->placements
            ->first(fn (CardProductPlacement $p) => $p->is_active
                && ($p->starts_at === null || $p->starts_at->isPast())
                && ($p->ends_at === null || $p->ends_at->isFuture()));
    }

    public function verificationAgeDays(): ?int
    {
        return $this->last_verified_at ? (int) $this->last_verified_at->diffInDays(now()) : null;
    }

    public function tagList(): array
    {
        return $this->tags->pluck('tag')->all();
    }
}
