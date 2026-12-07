<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\CardProduct;
use App\Models\Offer;
use App\Services\Audit\AuditLogger;
use App\Services\Billing\EntitlementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CardController extends Controller
{
    public function index(Request $request): View
    {
        $cards = $request->user()->cards()
            ->with(['cardProduct.issuer', 'cardProduct.network', 'cardProduct.programme', 'cardProduct.rules.publishedVersion'])
            ->orderBy('created_at')->get();

        return view('app.cards.index', ['cards' => $cards]);
    }

    public function create(): View
    {
        return view('app.cards.form', ['card' => null, 'products' => $this->products()]);
    }

    public function store(Request $request, EntitlementService $entitlements, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        $data = $this->validated($request, true);
        $entitlements->ensureWithinLimit($user, 'cards.max', $user->cards()->count());
        abort_if($user->cards()->count() >= config('trivcash.limits.max_cards_per_user'), 422, 'Card limit reached.');

        $card = $user->cards()->create($data);
        $audit->log('wallet.card_added', $card, ['card_product_id' => $card->card_product_id], $user);

        return redirect()->route('app.cards.show', $card)->with('success', 'Card added. Next, add its reward balance so TrivCash can track it.');
    }

    public function show(Request $request, string $card): View
    {
        $card = $this->owned($request->user()->cards(), $card);
        $card->load(['cardProduct.issuer', 'cardProduct.network', 'cardProduct.tags',
            'cardProduct.programme.transfersOut' => fn ($q) => $q->where('status', 'active')->with('toProgramme'),
            'cardProduct.rules.publishedVersion.category', 'cardProduct.rules.publishedVersion.merchant', 'loyaltyAccounts.programme']);
        $offers = Offer::live()->where(fn ($q) => $q->whereHas('cardProducts', fn ($c) => $c->whereKey($card->card_product_id))
            ->orWhereHas('issuers', fn ($i) => $i->whereKey($card->cardProduct->issuer_id)))->with('merchant')->limit(8)->get();

        return view('app.cards.show', ['card' => $card, 'product' => $card->cardProduct, 'offers' => $offers]);
    }

    public function edit(Request $request, string $card): View
    {
        $card = $this->owned($request->user()->cards(), $card, 'update');

        return view('app.cards.form', ['card' => $card, 'products' => $this->products()]);
    }

    public function update(Request $request, string $card, AuditLogger $audit): RedirectResponse
    {
        $card = $this->owned($request->user()->cards(), $card, 'update');
        $card->update($this->validated($request, false));
        $audit->log('wallet.card_updated', $card, [], $request->user());

        return redirect()->route('app.cards.show', $card)->with('success', 'Card updated.');
    }

    public function destroy(Request $request, string $card, AuditLogger $audit): RedirectResponse
    {
        $card = $this->owned($request->user()->cards(), $card, 'delete');
        $card->delete();
        $audit->log('wallet.card_removed', $card, [], $request->user());

        return redirect()->route('app.cards.index')->with('success', 'Card removed. Linked balances were kept and are no longer tied to this card.');
    }

    private function validated(Request $request, bool $creating): array
    {
        $rules = [
            'nickname' => ['nullable', 'string', 'max:60', 'not_regex:/\d{6,}/'],
            'statement_day' => ['nullable', 'integer', 'between:1,31'],
        ];
        if ($creating) {
            $rules['card_product_id'] = ['required', 'integer', Rule::exists('card_products', 'id')->where('status', 'published')];
        }

        return $request->validate($rules, [
            'nickname.not_regex' => 'Nicknames cannot contain long numbers. Please do not enter your card number.',
        ]);
    }

    private function products()
    {
        return CardProduct::published()->with(['issuer:id,name', 'network:id,name'])->orderBy('name')->get()->groupBy('issuer.name')->sortKeys();
    }
}
