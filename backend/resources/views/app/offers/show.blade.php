<x-layouts.app :title="$offer->title">
    @php use App\Domain\Support\Money; @endphp
    <x-ui.page-header :eyebrow="ucfirst(str_replace('_', ' ', $offer->type)).' offer'" :title="$offer->title" />
    <div class="mb-5 flex flex-wrap gap-2"><x-ui.verified :at="$offer->last_verified_at" :source="$offer->source_url" />@if($offer->is_sponsored)<x-ui.badge type="sponsored">Sponsored{{ $offer->partner ? ' by '.$offer->partner->name : '' }}</x-ui.badge>@endif @if($offer->is_demo)<x-ui.badge type="demo">Demo data</x-ui.badge>@endif</div>
    <div class="grid gap-6 lg:grid-cols-3">
        <section class="card card-pad lg:col-span-2 space-y-4">
            @if($offer->description)<p class="whitespace-pre-line text-[15px]">{{ $offer->description }}</p>@endif
            <dl class="grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="text-muted">Benefit</dt><dd class="font-medium">@if($offer->benefit_kind === 'bonus_points'){{ number_format($offer->bonus_points) }} bonus points @else {{ $offer->discount_bps ? \App\Domain\Rewards\ComparisonEngine::bpsLabel($offer->discount_bps) : '' }}{{ $offer->discount_bps && $offer->flat_benefit_paise ? ' + ' : '' }}{{ $offer->flat_benefit_paise ? Money::format($offer->flat_benefit_paise, false) : '' }} {{ str_replace('_', ' ', $offer->benefit_kind) }}@endif</dd></div>
                <div><dt class="text-muted">Maximum benefit</dt><dd class="font-medium">{{ $offer->max_benefit_paise ? Money::format($offer->max_benefit_paise, false) : 'Not capped in terms' }}</dd></div>
                <div><dt class="text-muted">Minimum spend</dt><dd class="font-medium">{{ $offer->min_spend_paise ? Money::format($offer->min_spend_paise, false) : 'None' }}</dd></div>
                <div><dt class="text-muted">Valid</dt><dd class="font-medium">{{ $offer->starts_at?->format('j M Y') ?? '—' }} to {{ $offer->ends_at?->format('j M Y') ?? 'not stated' }}</dd></div>
                <div><dt class="text-muted">Merchant</dt><dd class="font-medium">{{ $offer->merchant?->name ?? 'Any' }}</dd></div>
                <div><dt class="text-muted">Combines with card rewards</dt><dd class="font-medium">{{ $offer->stackable_with_rewards === null ? 'Terms do not say' : ($offer->stackable_with_rewards ? 'Yes' : 'No') }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-muted">Eligible cards</dt><dd class="font-medium">{{ $offer->cardProducts->isNotEmpty() ? $offer->cardProducts->map(fn ($c) => $c->issuer->name.' '.$c->name)->implode(', ') : ($offer->issuers->isNotEmpty() ? 'All '.$offer->issuers->pluck('name')->implode(', ').' cards' : 'See terms') }}@if($offer->networks->isNotEmpty()) · {{ $offer->networks->pluck('name')->implode(', ') }} only @endif</dd></div>
                @if($offer->payment_methods)<div class="sm:col-span-2"><dt class="text-muted">Payment methods</dt><dd class="font-medium">{{ collect($offer->payment_methods)->map(fn ($m) => \App\Domain\Rewards\PaymentMethod::label($m))->implode(', ') }}</dd></div>@endif
            </dl>
            @if($offer->conditions->isNotEmpty())
                <div><h2 class="text-sm font-semibold">Conditions</h2><ul class="mt-2 space-y-2 text-sm">@foreach($offer->conditions as $c)<li><strong>{{ $c->label }}:</strong> {{ $c->description }}</li>@endforeach</ul></div>
            @endif
            @if($offer->terms)<details class="text-sm"><summary class="cursor-pointer font-medium">Full terms as recorded</summary><p class="mt-2 whitespace-pre-line text-muted">{{ $offer->terms }}</p></details>@endif
        </section>
        @if($offer->giftCard)
            @php $g = $offer->giftCard; @endphp
            <section class="card card-pad space-y-3 text-sm" aria-labelledby="gc-h">
                <h2 id="gc-h" class="text-base font-semibold">Gift card: {{ $g->brand }}</h2>
                <div><h3 class="font-medium">Where it can be used</h3><p class="text-muted whitespace-pre-line">{{ $g->usable_at }}</p></div>
                <div><h3 class="font-medium">Restrictions</h3><p class="text-muted whitespace-pre-line">{{ $g->restrictions }}</p></div>
                <div><h3 class="font-medium">Validity</h3><p class="text-muted">{{ $g->validity }}</p></div>
                <div><h3 class="font-medium">Refunds</h3><p class="text-muted whitespace-pre-line">{{ $g->refund_policy }}</p></div>
                @if($g->important_conditions)<div><h3 class="font-medium">Important</h3><p class="text-muted whitespace-pre-line">{{ $g->important_conditions }}</p></div>@endif
                <x-ui.alert type="neutral">Gift card purchase through TrivCash is not available yet. Buy from the brand or an authorised seller.</x-ui.alert>
            </section>
        @endif
    </div>
</x-layouts.app>
