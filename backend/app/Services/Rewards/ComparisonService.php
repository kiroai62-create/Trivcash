<?php

namespace App\Services\Rewards;

use App\Domain\Rewards\CapUsage;
use App\Domain\Rewards\CardCandidate;
use App\Domain\Rewards\ComparisonEngine;
use App\Domain\Rewards\ComparisonResult;
use App\Domain\Rewards\OfferData;
use App\Domain\Rewards\ProgrammeData;
use App\Domain\Rewards\PurchaseContext;
use App\Models\CardProduct;
use App\Models\Merchant;
use App\Models\Offer;
use App\Models\PurchaseComparison;
use App\Models\RewardRuleVersion;
use App\Models\SpendingCategory;
use App\Models\User;
use App\Models\UserCard;
use App\Models\UserOffer;
use DateTimeImmutable;
use Illuminate\Support\Collection;

/**
 * Single entry point for purchase comparisons used by the web app, the
 * public calculator and the mobile API, so every client gets identical results.
 */
class ComparisonService
{
    public function engine(): ComparisonEngine
    {
        return new ComparisonEngine(
            (int) config('trivcash.rules.stale_warning_days'),
            (int) config('trivcash.rules.stale_block_days'),
            (int) config('trivcash.rules.close_call_bps'),
        );
    }

    /**
     * @param  array{amount_paise:int, spending_category_id:?int, merchant_id:?int, payment_method:string, international?:bool, date?:?string}  $input
     * @param  list<int>  $userCardIds  Must belong to $user (enforced here)
     * @param  array<int, array{points_used?:?int, cashback_used_paise?:?int}>  $capUsage  keyed by user_card_id
     */
    public function compareForUser(User $user, array $input, array $userCardIds, array $capUsage = [], bool $includeUserOffers = true): ComparisonResult
    {
        $cards = UserCard::query()
            ->where('user_id', $user->id) // owner scope: never trust the ids alone
            ->whereIn('id', $userCardIds)
            ->with($this->cardRelations('cardProduct.'))
            ->get();

        $candidates = $cards->map(fn (UserCard $uc) => $this->candidate(
            $uc->cardProduct,
            $uc->id,
            $uc->nickname ? "{$uc->nickname} ({$uc->cardProduct->name})" : null,
            isset($capUsage[$uc->id]) ? new CapUsage($capUsage[$uc->id]['points_used'] ?? null, $capUsage[$uc->id]['cashback_used_paise'] ?? null) : null,
        ))->values()->all();

        $offers = $this->offersFor($input);
        if ($includeUserOffers) {
            $offers = [...$offers, ...$this->userOffers($user, $input)];
        }

        return $this->engine()->compare($this->context($input), $candidates, $offers, new DateTimeImmutable);
    }

    /** Public calculator: published card products only, no personal data, nothing stored. */
    public function compareProducts(array $input, array $cardProductIds): ComparisonResult
    {
        $products = CardProduct::published()->whereIn('id', $cardProductIds)->with($this->cardRelations(''))->get();
        $candidates = $products->map(fn (CardProduct $p) => $this->candidate($p, null))->values()->all();

        return $this->engine()->compare($this->context($input), $candidates, $this->offersFor($input), new DateTimeImmutable);
    }

    public function store(User $user, ComparisonResult $result): PurchaseComparison
    {
        $data = $result->toArray();

        return $user->comparisons()->create([
            'amount_paise' => $result->context->amountPaise,
            'spending_category_id' => $result->context->categoryId,
            'merchant_id' => $result->context->merchantId,
            'payment_method' => $result->context->paymentMethod,
            'decision' => $result->decision,
            'best_card_product_id' => $result->best?->card->cardProductId,
            'engine_version' => $result->engineVersion,
            'result' => $data,
        ]);
    }

    private function cardRelations(string $prefix): array
    {
        return [
            $prefix.'issuer', $prefix.'network', $prefix.'programme',
            $prefix.'rules.publishedVersion',
        ];
    }

    private function candidate(CardProduct $p, ?int $userCardId, ?string $displayName = null, ?CapUsage $capUsage = null): CardCandidate
    {
        $rules = $p->status === 'published'
            ? $p->rules->map(fn ($r) => $r->publishedVersion?->setRelation('rule', $r))
                ->filter()
                ->map(fn (RewardRuleVersion $v) => $v->toRuleData())
                ->values()->all()
            : [];

        $programme = $p->programme ? new ProgrammeData(
            $p->programme->id,
            $p->programme->name,
            $p->programme->reference_value_paise === null ? null : (string) $p->programme->reference_value_paise,
            $p->programme->value_basis,
            $p->programme->value_source_url,
        ) : null;

        return new CardCandidate(
            cardProductId: $p->id,
            name: $displayName ?? $p->name,
            issuerId: $p->issuer_id,
            issuerName: $p->issuer->name,
            network: $p->network->key,
            programme: $programme,
            rules: $rules,
            userCardId: $userCardId,
            capUsage: $capUsage,
            forexMarkupBps: $p->forex_markup_bps,
        );
    }

    /** @return list<OfferData> */
    private function offersFor(array $input): array
    {
        $merchantId = $input['merchant_id'] ?? null;
        $categoryId = $input['spending_category_id'] ?? null;

        return Offer::query()
            ->where('status', 'active')
            ->whereIn('type', ['bank', 'merchant', 'travel'])
            ->where(fn ($q) => $q->whereNull('merchant_id')->when($merchantId, fn ($q2) => $q2->orWhere('merchant_id', $merchantId)))
            ->with(['cardProducts:id', 'issuers:id', 'networks:id,key', 'categories:id'])
            ->limit(200)
            ->get()
            ->filter(fn (Offer $o) => $o->categories->isEmpty() || ($categoryId && $o->categories->contains('id', $categoryId)))
            ->map(fn (Offer $o) => $o->toOfferData())
            ->values()->all();
    }

    /** @return list<OfferData> */
    private function userOffers(User $user, array $input): array
    {
        $merchantId = $input['merchant_id'] ?? null;

        return UserOffer::query()
            ->where('user_id', $user->id)
            ->where(fn ($q) => $q->whereNull('ends_on')->orWhere('ends_on', '>=', now()->toDateString()))
            ->where(fn ($q) => $q->whereNull('merchant_id')->when($merchantId, fn ($q2) => $q2->orWhere('merchant_id', $merchantId)))
            ->limit(50)
            ->get()
            ->map(fn (UserOffer $o) => new OfferData(
                id: 1_000_000_000 + $o->id,
                title: $o->title,
                benefitKind: $o->benefit_kind,
                discountBps: (int) $o->discount_bps,
                flatBenefitPaise: (int) $o->flat_benefit_paise,
                maxBenefitPaise: $o->max_benefit_paise,
                minSpendPaise: (int) $o->min_spend_paise,
                endsAt: $o->ends_on?->endOfDay()->toDateTimeImmutable(),
                cardProductIds: $o->card_product_id ? [$o->card_product_id] : null,
                merchantId: $o->merchant_id,
                stackableWithRewards: $o->stackable_with_rewards,
                userEntered: true,
            ))->values()->all();
    }

    private function context(array $input): PurchaseContext
    {
        $category = isset($input['spending_category_id']) ? SpendingCategory::find($input['spending_category_id']) : null;
        $merchant = isset($input['merchant_id']) ? Merchant::find($input['merchant_id']) : null;

        // A merchant implies its category when the user did not choose one.
        if ($category === null && $merchant?->spending_category_id) {
            $category = SpendingCategory::find($merchant->spending_category_id);
        }

        return new PurchaseContext(
            amountPaise: (int) $input['amount_paise'],
            categoryId: $category?->id,
            merchantId: $merchant?->id,
            paymentMethod: $input['payment_method'],
            date: isset($input['date']) ? new DateTimeImmutable($input['date'].' 12:00:00') : new DateTimeImmutable,
            international: (bool) ($input['international'] ?? false),
            categoryName: $category?->name,
            merchantName: $merchant?->name,
        );
    }

    /** Card products that can be selected in comparisons (published only). */
    public function selectableProducts(): Collection
    {
        return CardProduct::published()->with('issuer:id,name')->orderBy('name')->get(['id', 'name', 'issuer_id', 'slug']);
    }
}
