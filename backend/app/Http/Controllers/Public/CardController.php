<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\CardNetwork;
use App\Models\CardProduct;
use App\Models\CardProductTag;
use App\Models\Issuer;
use App\Models\Offer;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CardController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'issuer' => ['nullable', 'integer'],
            'network' => ['nullable', 'string', 'max:32'],
            'tag' => ['nullable', 'in:'.implode(',', CardProductTag::TAGS)],
            'max_fee' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'sort' => ['nullable', 'in:name,fee'],
        ]);

        $query = CardProduct::published()
            ->with(['issuer:id,name', 'network:id,key,name', 'programme:id,name', 'tags', 'placements.partner'])
            ->when($filters['q'] ?? null, function ($q, $term) {
                $like = '%'.addcslashes($term, '%_').'%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhereHas('issuer', fn ($i) => $i->where('name', 'like', $like)));
            })
            ->when($filters['issuer'] ?? null, fn ($q, $id) => $q->where('issuer_id', $id))
            ->when($filters['network'] ?? null, fn ($q, $key) => $q->whereHas('network', fn ($n) => $n->where('key', $key)))
            ->when($filters['tag'] ?? null, fn ($q, $tag) => $q->whereHas('tags', fn ($t) => $t->where('tag', $tag)))
            ->when(isset($filters['max_fee']), fn ($q) => $q->whereNotNull('annual_fee_paise')->where('annual_fee_paise', '<=', $filters['max_fee'] * 100));

        // Ordering is by name or fee only. Sponsorship never changes the order.
        $query = ($filters['sort'] ?? 'name') === 'fee'
            ? $query->orderByRaw('annual_fee_paise IS NULL')->orderBy('annual_fee_paise')->orderBy('name')
            : $query->orderBy('name');

        return view('public.cards.index', [
            'cards' => $query->paginate(18)->withQueryString(),
            'issuers' => Issuer::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'networks' => CardNetwork::orderBy('name')->get(['key', 'name']),
            'tags' => CardProductTag::TAGS,
            'filters' => $filters,
        ]);
    }

    public function show(CardProduct $cardProduct): View
    {
        abort_unless($cardProduct->status === 'published', 404);
        $cardProduct->load([
            'issuer', 'network', 'programme.transfersOut' => fn ($q) => $q->where('status', 'active')->with('toProgramme'),
            'tags', 'placements.partner', 'rules.publishedVersion.category', 'rules.publishedVersion.merchant',
        ]);
        $offers = Offer::live()->whereHas('cardProducts', fn ($q) => $q->whereKey($cardProduct->id))->with('merchant')->limit(10)->get();

        return view('public.cards.show', ['card' => $cardProduct, 'offers' => $offers]);
    }

    public function compare(Request $request): View
    {
        $data = $request->validate(['ids' => ['nullable', 'array', 'max:4'], 'ids.*' => ['integer']]);
        $cards = CardProduct::published()->whereIn('id', $data['ids'] ?? [])
            ->with(['issuer', 'network', 'programme', 'tags', 'placements.partner', 'rules.publishedVersion.category', 'rules.publishedVersion.merchant'])
            ->get();

        return view('public.cards.compare', [
            'cards' => $cards,
            'all' => CardProduct::published()->with('issuer:id,name')->orderBy('name')->get(['id', 'name', 'issuer_id']),
        ]);
    }
}
