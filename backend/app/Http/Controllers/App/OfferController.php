<?php

namespace App\Http\Controllers\App;

use App\Domain\Support\Money;
use App\Http\Controllers\Controller;
use App\Models\CardProduct;
use App\Models\Merchant;
use App\Models\Offer;
use App\Services\Billing\EntitlementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OfferController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'type' => ['nullable', 'in:'.implode(',', Offer::TYPES)],
            'mine' => ['nullable', 'boolean'],
            'q' => ['nullable', 'string', 'max:80'],
        ]);
        $user = $request->user();
        $productIds = $user->cards()->pluck('card_product_id');
        $issuerIds = CardProduct::whereIn('id', $productIds)->pluck('issuer_id');

        $offers = Offer::live()
            ->with(['merchant', 'cardProducts:id,name', 'issuers:id,name', 'networks:id,name', 'giftCard'])
            ->when($filters['type'] ?? null, fn ($q, $t) => $q->where('type', $t))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where('title', 'like', '%'.addcslashes($term, '%_').'%'))
            ->when(! empty($filters['mine']), fn ($q) => $q->where(fn ($w) => $w
                ->whereHas('cardProducts', fn ($c) => $c->whereIn('card_products.id', $productIds))
                ->orWhereHas('issuers', fn ($i) => $i->whereIn('issuers.id', $issuerIds))))
            ->orderByRaw('ends_at IS NULL')->orderBy('ends_at')
            ->paginate(20)->withQueryString();

        return view('app.offers.index', [
            'offers' => $offers,
            'filters' => $filters,
            'userOffers' => $user->userOffers()->with('merchant', 'cardProduct')->latest()->get(),
            'merchants' => Merchant::where('is_active', true)->orderBy('name')->limit(500)->get(['id', 'name']),
            'cards' => $user->cards()->with('cardProduct:id,name')->get(),
        ]);
    }

    public function show(Offer $offer): View
    {
        // Only live offers are visible to customers.
        abort_unless(Offer::live()->whereKey($offer->id)->exists(), 404);
        $offer->load(['merchant', 'cardProducts.issuer', 'issuers', 'networks', 'categories', 'conditions', 'giftCard', 'partner']);

        return view('app.offers.show', ['offer' => $offer]);
    }

    public function storeUserOffer(Request $request, EntitlementService $entitlements): RedirectResponse
    {
        $user = $request->user();
        abort_unless($entitlements->enabled($user, 'user_offers'), 403, 'Adding your own offers is not included in your plan.');
        abort_if($user->userOffers()->count() >= 50, 422, 'You can save up to 50 offers.');

        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'merchant_id' => ['nullable', 'integer', 'exists:merchants,id'],
            'card_product_id' => ['nullable', 'integer', Rule::in($user->cards()->pluck('card_product_id')->all())],
            'benefit_kind' => ['required', 'in:instant_discount,cashback'],
            'percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'flat' => ['nullable', 'string', 'max:16'],
            'max_benefit' => ['nullable', 'string', 'max:16'],
            'min_spend' => ['nullable', 'string', 'max:16'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:today'],
            'stackable_with_rewards' => ['nullable', 'in:yes,no,unknown'],
        ]);

        $money = function (?string $v, string $field) {
            if ($v === null || $v === '') {
                return null;
            }
            $p = Money::parseRupees($v);
            if ($p === null) {
                throw ValidationException::withMessages([$field => 'Enter an amount in rupees.']);
            }

            return $p;
        };
        $bps = isset($data['percent']) ? (int) round(((float) $data['percent']) * 100) : 0;
        $flat = $money($data['flat'] ?? null, 'flat') ?? 0;
        if ($bps === 0 && $flat === 0) {
            throw ValidationException::withMessages(['percent' => 'Enter a percentage or a flat amount.']);
        }

        $user->userOffers()->create([
            'title' => $data['title'],
            'merchant_id' => $data['merchant_id'] ?? null,
            'card_product_id' => $data['card_product_id'] ?? null,
            'benefit_kind' => $data['benefit_kind'],
            'discount_bps' => $bps,
            'flat_benefit_paise' => $flat,
            'max_benefit_paise' => $money($data['max_benefit'] ?? null, 'max_benefit'),
            'min_spend_paise' => $money($data['min_spend'] ?? null, 'min_spend') ?? 0,
            'ends_on' => $data['ends_on'] ?? null,
            'stackable_with_rewards' => match ($data['stackable_with_rewards'] ?? 'unknown') {
                'yes' => true, 'no' => false, default => null
            },
        ]);

        return back()->with('success', 'Offer saved. It is only visible to you and is labelled as unverified in comparisons.');
    }

    public function destroyUserOffer(Request $request, string $userOffer): RedirectResponse
    {
        $this->owned($request->user()->userOffers(), $userOffer, 'delete')->delete();

        return back()->with('success', 'Offer removed.');
    }
}
