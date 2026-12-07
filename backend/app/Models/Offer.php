<?php

namespace App\Models;

use App\Domain\Rewards\OfferData;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'type', 'title', 'description', 'merchant_id', 'benefit_kind', 'discount_bps', 'flat_benefit_paise',
    'bonus_points', 'max_benefit_paise', 'min_spend_paise', 'starts_at', 'ends_at', 'status',
    'stackable_with_rewards', 'stackable_with_other_offers', 'payment_methods', 'terms', 'source_url',
    'last_verified_at', 'is_sponsored', 'affiliate_partner_id', 'is_demo',
])]
class Offer extends Model
{
    public const TYPES = ['bank', 'merchant', 'travel', 'gift_card'];

    public const STATUSES = ['pending_review', 'active', 'expired', 'disabled'];

    public const KINDS = ['instant_discount', 'cashback', 'bonus_points'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'last_verified_at' => 'datetime',
            'stackable_with_rewards' => 'boolean',
            'stackable_with_other_offers' => 'boolean',
            'payment_methods' => 'array',
            'is_sponsored' => 'boolean',
            'is_demo' => 'boolean',
        ];
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function cardProducts(): BelongsToMany
    {
        return $this->belongsToMany(CardProduct::class);
    }

    public function issuers(): BelongsToMany
    {
        return $this->belongsToMany(Issuer::class);
    }

    public function networks(): BelongsToMany
    {
        return $this->belongsToMany(CardNetwork::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(SpendingCategory::class);
    }

    public function conditions(): HasMany
    {
        return $this->hasMany(OfferCondition::class)->orderBy('sort');
    }

    public function giftCard(): HasOne
    {
        return $this->hasOne(GiftCardDetail::class);
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(AffiliatePartner::class, 'affiliate_partner_id');
    }

    /** Active, verified and within dates. */
    public function scopeLive(Builder $query): Builder
    {
        return $query->where('status', 'active')
            ->whereNotNull('last_verified_at')
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()));
    }

    public function effectiveStatus(): string
    {
        if ($this->status === 'active' && $this->ends_at !== null && $this->ends_at->isPast()) {
            return 'expired';
        }

        return $this->status;
    }

    public function toOfferData(): OfferData
    {
        return new OfferData(
            id: $this->id,
            title: $this->title,
            benefitKind: $this->benefit_kind,
            discountBps: (int) $this->discount_bps,
            flatBenefitPaise: (int) $this->flat_benefit_paise,
            bonusPoints: (int) $this->bonus_points,
            maxBenefitPaise: $this->max_benefit_paise === null ? null : (int) $this->max_benefit_paise,
            minSpendPaise: (int) $this->min_spend_paise,
            startsAt: $this->starts_at?->toDateTimeImmutable(),
            endsAt: $this->ends_at?->toDateTimeImmutable(),
            status: $this->effectiveStatus(),
            cardProductIds: $this->cardProducts->isEmpty() ? null : $this->cardProducts->pluck('id')->all(),
            issuerIds: $this->issuers->isEmpty() ? null : $this->issuers->pluck('id')->all(),
            networks: $this->networks->isEmpty() ? null : $this->networks->pluck('key')->all(),
            merchantId: $this->merchant_id,
            categoryIds: $this->categories->isEmpty() ? null : $this->categories->pluck('id')->all(),
            paymentMethods: $this->payment_methods ?: null,
            stackableWithRewards: $this->stackable_with_rewards,
            stackableWithOtherOffers: (bool) $this->stackable_with_other_offers,
            sourceUrl: $this->source_url,
            lastVerifiedAt: $this->last_verified_at?->toDateTimeImmutable(),
        );
    }
}
