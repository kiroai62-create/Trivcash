<x-layouts.app title="Offers and gift cards">
    @php use App\Domain\Support\Money; @endphp
    <x-ui.page-header title="Offers and gift cards" subtitle="Verified offers that are live today. Always check the official terms before you pay." />
    <form method="GET" class="card card-pad mb-6 flex flex-col gap-3 sm:flex-row sm:items-end" role="search">
        <div class="flex-1"><x-ui.field name="q" label="Search offers" :value="$filters['q'] ?? ''" /></div>
        <x-ui.field name="type" label="Type" type="select"><option value="">All types</option>@foreach(\App\Models\Offer::TYPES as $t)<option value="{{ $t }}" @selected(($filters['type'] ?? '') === $t)>{{ ucfirst(str_replace('_', ' ', $t)) }}</option>@endforeach</x-ui.field>
        <label class="flex min-h-10 items-center gap-2 text-sm"><input type="checkbox" class="checkbox" name="mine" value="1" @checked(! empty($filters['mine']))> For my cards</label>
        <button class="btn btn-primary">Filter</button>
    </form>
    @if($offers->isEmpty())
        <x-ui.empty icon="tag" title="No live offers match">Offers appear here once our team has verified them against the issuer's or merchant's terms.</x-ui.empty>
    @else
        <ul class="grid gap-4 md:grid-cols-2">
            @foreach($offers as $o)
                <li class="card card-pad flex flex-col">
                    <div class="flex flex-wrap items-center gap-2"><span class="badge badge-neutral">{{ ucfirst(str_replace('_', ' ', $o->type)) }}</span>@if($o->is_sponsored)<x-ui.badge type="sponsored">Sponsored</x-ui.badge>@endif @if($o->is_demo)<x-ui.badge type="demo">Demo</x-ui.badge>@endif</div>
                    <h2 class="mt-2 text-base font-semibold break-anywhere"><a href="{{ route('app.offers.show', $o) }}" class="text-ink-900">{{ $o->title }}</a></h2>
                    <p class="mt-1 text-sm text-muted">{{ $o->merchant?->name ?? 'Any merchant' }} · @if($o->cardProducts->isNotEmpty()){{ $o->cardProducts->pluck('name')->take(2)->implode(', ') }}@elseif($o->issuers->isNotEmpty()){{ $o->issuers->pluck('name')->implode(', ') }} cards @else Eligible cards in terms @endif</p>
                    <dl class="mt-3 grid grid-cols-2 gap-2 text-sm">
                        <div><dt class="text-xs text-muted">Min spend</dt><dd>{{ $o->min_spend_paise ? Money::format($o->min_spend_paise, false) : 'None' }}</dd></div>
                        <div><dt class="text-xs text-muted">Max benefit</dt><dd>{{ $o->max_benefit_paise ? Money::format($o->max_benefit_paise, false) : 'Not capped in terms' }}</dd></div>
                        <div><dt class="text-xs text-muted">Valid until</dt><dd>{{ $o->ends_at?->format('j M Y') ?? 'Not stated' }}</dd></div>
                        <div><dt class="text-xs text-muted">Verified</dt><dd>{{ $o->last_verified_at->format('j M Y') }}</dd></div>
                    </dl>
                    <a href="{{ route('app.offers.show', $o) }}" class="mt-4 text-sm font-medium">Full terms<span class="sr-only"> for {{ $o->title }}</span></a>
                </li>
            @endforeach
        </ul>
        <div class="mt-4">{{ $offers->links() }}</div>
    @endif

    <section id="my-offers" class="card mt-10" aria-labelledby="my-offers-h">
        <div class="card-header"><div><h2 id="my-offers-h" class="card-title">Offers you added</h2><p class="card-subtitle">Saw an offer elsewhere? Add it so comparisons can include it. Only you can see these, and they are marked as unverified.</p></div></div>
        @if($userOffers->isNotEmpty())
            <ul class="divide-y divide-line">@foreach($userOffers as $uo)
                <li class="flex flex-wrap items-center justify-between gap-3 px-6 py-3 text-sm">
                    <div><p class="font-medium">{{ $uo->title }}</p><p class="text-xs text-muted">{{ $uo->merchant?->name ?? 'Any merchant' }}@if($uo->cardProduct) · {{ $uo->cardProduct->name }}@endif · {{ $uo->discount_bps ? \App\Domain\Rewards\ComparisonEngine::bpsLabel($uo->discount_bps) : Money::format($uo->flat_benefit_paise, false) }}@if($uo->ends_on) · until {{ $uo->ends_on->format('j M Y') }}@endif</p></div>
                    <form method="POST" action="{{ route('app.my-offers.destroy', $uo) }}" data-confirm="Remove this offer?">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm"><x-icon name="trash" class="size-4" /><span class="sr-only">Remove {{ $uo->title }}</span></button></form>
                </li>
            @endforeach</ul>
        @endif
        <form method="POST" action="{{ route('app.my-offers.store') }}" class="card-pad space-y-4 border-t border-line">
            @csrf
            <x-ui.field name="title" label="Offer title" required maxlength="200" />
            <div class="form-grid">
                <x-ui.field name="merchant_id" label="Merchant" type="select"><option value="">Any</option>@foreach($merchants as $m)<option value="{{ $m->id }}">{{ $m->name }}</option>@endforeach</x-ui.field>
                <x-ui.field name="card_product_id" label="Card" type="select"><option value="">Any of my cards</option>@foreach($cards as $c)<option value="{{ $c->card_product_id }}">{{ $c->displayName() }}</option>@endforeach</x-ui.field>
                <x-ui.field name="benefit_kind" label="Type" type="select"><option value="instant_discount">Instant discount</option><option value="cashback">Cashback</option></x-ui.field>
                <x-ui.field name="percent" label="Percent off" type="number" step="0.01" min="0" max="100" />
                <x-ui.field name="flat" label="Flat amount" prefix="₹" inputmode="decimal" />
                <x-ui.field name="max_benefit" label="Maximum benefit" prefix="₹" inputmode="decimal" />
                <x-ui.field name="min_spend" label="Minimum spend" prefix="₹" inputmode="decimal" />
                <x-ui.field name="ends_on" label="Valid until" type="date" />
                <x-ui.field name="stackable_with_rewards" label="Card rewards also apply?" type="select"><option value="unknown">Not sure</option><option value="yes">Yes</option><option value="no">No</option></x-ui.field>
            </div>
            <button class="btn btn-secondary"><x-icon name="plus" class="size-4" />Save offer</button>
        </form>
    </section>
</x-layouts.app>
