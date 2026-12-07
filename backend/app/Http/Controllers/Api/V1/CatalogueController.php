<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Rewards\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\CardNetwork;
use App\Models\CardProduct;
use App\Models\Issuer;
use App\Models\Merchant;
use App\Models\Offer;
use App\Models\RewardProgramme;
use App\Models\SpendingCategory;
use App\Models\TransferRule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogueController extends Controller
{
    public function meta(): JsonResponse
    {
        return Present::ok([
            'issuers' => Issuer::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'networks' => CardNetwork::orderBy('name')->get(['key', 'name']),
            'categories' => SpendingCategory::where('is_active', true)->orderBy('sort')->get(['id', 'name', 'slug']),
            'merchants' => Merchant::where('is_active', true)->orderBy('name')->limit(1000)->get(['id', 'name', 'spending_category_id']),
            'payment_methods' => collect(PaymentMethod::ALL)->map(fn ($m) => ['key' => $m, 'label' => PaymentMethod::label($m)]),
        ]);
    }

    public function products(Request $request): JsonResponse
    {
        $request->validate(['q' => ['nullable', 'string', 'max:80'], 'issuer_id' => ['nullable', 'integer'], 'network' => ['nullable', 'string', 'max:32'], 'tag' => ['nullable', 'string', 'max:32']]);
        $p = CardProduct::published()->with(['issuer:id,name', 'network:id,key,name', 'programme:id,name', 'tags'])
            ->when($request->query('q'), fn ($q, $t) => $q->where('name', 'like', '%'.addcslashes($t, '%_').'%'))
            ->when($request->query('issuer_id'), fn ($q, $id) => $q->where('issuer_id', $id))
            ->when($request->query('network'), fn ($q, $k) => $q->whereHas('network', fn ($n) => $n->where('key', $k)))
            ->when($request->query('tag'), fn ($q, $t) => $q->whereHas('tags', fn ($x) => $x->where('tag', $t)))
            ->orderBy('name')->paginate(Present::perPage());

        return Present::page($p, fn ($c) => Present::product($c));
    }

    public function product(CardProduct $cardProduct): JsonResponse
    {
        abort_unless($cardProduct->status === 'published', 404);
        $cardProduct->load(['issuer', 'network', 'programme', 'tags', 'placements', 'rules.publishedVersion.category', 'rules.publishedVersion.merchant']);

        return Present::ok(Present::product($cardProduct, true));
    }

    public function programmes(): JsonResponse
    {
        return Present::ok(RewardProgramme::where('is_active', true)->orderBy('type')->orderBy('name')
            ->get(['id', 'name', 'type', 'website_url', 'reference_value_paise', 'value_basis', 'expiry_policy', 'is_demo']));
    }

    public function transfers(): JsonResponse
    {
        return Present::ok(TransferRule::active()->with('fromProgramme:id,name', 'toProgramme:id,name')->get()->map(fn ($t) => [
            'id' => $t->id, 'from' => ['id' => $t->from_programme_id, 'name' => $t->fromProgramme->name], 'to' => ['id' => $t->to_programme_id, 'name' => $t->toProgramme->name],
            'ratio_from' => $t->ratio_from, 'ratio_to' => $t->ratio_to, 'minimum_source_points' => $t->minimum_source_points, 'source_multiple' => $t->source_multiple,
            'fee_paise' => $t->fee_paise, 'estimated_time' => $t->estimated_time, 'irreversible' => $t->irreversible,
            'source_url' => $t->source_url, 'last_verified_at' => Present::date($t->last_verified_at),
        ]));
    }

    public function offers(Request $request): JsonResponse
    {
        $request->validate(['type' => ['nullable', 'in:'.implode(',', Offer::TYPES)], 'mine' => ['nullable', 'boolean']]);
        $user = $request->user();
        $productIds = $user->cards()->pluck('card_product_id');
        $p = Offer::live()->with('merchant:id,name')
            ->when($request->query('type'), fn ($q, $t) => $q->where('type', $t))
            ->when($request->boolean('mine'), fn ($q) => $q->where(fn ($w) => $w->whereHas('cardProducts', fn ($c) => $c->whereIn('card_products.id', $productIds))
                ->orWhereHas('issuers', fn ($i) => $i->whereIn('issuers.id', CardProduct::whereIn('id', $productIds)->pluck('issuer_id')))))
            ->orderByRaw('ends_at IS NULL')->orderBy('ends_at')->paginate(Present::perPage());

        return Present::page($p, fn ($o) => Present::offer($o));
    }

    public function offer(Offer $offer): JsonResponse
    {
        abort_unless(Offer::live()->whereKey($offer->id)->exists(), 404);
        $offer->load(['merchant', 'cardProducts', 'issuers', 'networks', 'conditions', 'giftCard']);

        return Present::ok(Present::offer($offer, true));
    }
}
