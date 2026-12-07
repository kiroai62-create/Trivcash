<x-layouts.public :title="$card->name.' by '.$card->issuer->name" :description="'Fees, reward rules and benefits for the '.$card->issuer->name.' '.$card->name.', with sources and verification dates.'">
    @php $placement = $card->activePlacement(); @endphp
    <div class="container-page py-12">
        <nav aria-label="Breadcrumb" class="mb-4 text-sm"><a href="{{ route('cards.index') }}">Cards</a> <span class="text-muted">/ {{ $card->name }}</span></nav>
        <x-ui.page-header :eyebrow="$card->issuer->name" :title="$card->name">
            <x-slot:actions>
                @auth<a href="{{ route('app.cards.create', ['product' => $card->id]) }}" class="btn btn-primary"><x-icon name="plus" class="size-4" />Add to my wallet</a>@endauth
                @if($placement?->apply_url)<a href="{{ $placement->apply_url }}" class="btn btn-secondary" rel="sponsored noopener" target="_blank">Apply on partner site<x-icon name="external" class="size-4" /></a>@endif
            </x-slot:actions>
        </x-ui.page-header>
        <div class="mb-6 flex flex-wrap gap-2">
            <x-ui.verified :at="$card->last_verified_at" :source="$card->official_url" />
            @if($card->is_demo)<x-ui.badge type="demo">Demo data, not a real card</x-ui.badge>@endif
            @if($placement)<x-ui.badge type="sponsored">{{ $placement->placement_type === 'affiliate' ? 'Affiliate link: TrivCash may earn a commission' : 'Sponsored listing' }}</x-ui.badge>@endif
        </div>
        <div class="grid gap-6 lg:grid-cols-3">
            <section class="card card-pad lg:col-span-2" aria-labelledby="facts"><h2 id="facts" class="mb-4 text-base font-semibold">Key facts</h2>@include('partials.card-facts', ['product' => $card])</section>
            <section class="card card-pad" aria-labelledby="benefits"><h2 id="benefits" class="text-base font-semibold">Benefits summary</h2><p class="mt-2 whitespace-pre-line text-sm text-muted">{{ $card->benefits_summary ?: 'Not recorded.' }}</p>
                @if($card->eligibility)<h3 class="mt-4 text-sm font-semibold">Eligibility</h3><p class="mt-1 whitespace-pre-line text-sm text-muted">{{ $card->eligibility }}</p>@endif
            </section>
        </div>
        <section class="card mt-6" aria-labelledby="rules"><div class="card-header"><h2 id="rules" class="card-title">Reward rules</h2></div>@include('partials.card-rules', ['product' => $card])</section>
        @if($card->programme && $card->programme->transfersOut->isNotEmpty())
            <section class="card mt-6" aria-labelledby="transfers">
                <div class="card-header"><h2 id="transfers" class="card-title">Transfer partners for {{ $card->programme->name }}</h2></div>
                <div class="table-wrap"><table class="table"><thead><tr><th>To</th><th>Ratio</th><th>Minimum</th><th>Fee</th><th>Time</th><th>Verification</th></tr></thead><tbody>
                @foreach($card->programme->transfersOut as $t)
                    <tr><td class="font-medium">{{ $t->toProgramme->name }}</td><td>{{ $t->ratio_from }} : {{ $t->ratio_to }}</td><td>{{ $t->minimum_source_points ? number_format($t->minimum_source_points) : '—' }}</td><td>{{ $t->fee_paise === null ? 'Unknown' : \App\Domain\Support\Money::format($t->fee_paise) }}</td><td>{{ $t->estimated_time ?? 'Unknown' }}</td><td><x-ui.verified :at="$t->last_verified_at" :source="$t->source_url" /></td></tr>
                @endforeach
                </tbody></table></div>
            </section>
        @endif
        @if($offers->isNotEmpty())
            <section class="mt-6" aria-labelledby="offers"><h2 id="offers" class="mb-3 text-base font-semibold">Current offers for this card</h2>
                <ul class="grid gap-3 sm:grid-cols-2">@foreach($offers as $offer)<li class="card card-pad"><p class="font-medium">{{ $offer->title }}</p><p class="text-sm text-muted">{{ $offer->merchant?->name }} · ends {{ $offer->ends_at?->format('j M Y') ?? 'date not set' }}</p></li>@endforeach</ul>
            </section>
        @endif
        <p class="mt-8 text-xs text-muted">Card names and trademarks belong to their owners. Information is collected from public sources and may change; confirm with the issuer before applying.</p>
    </div>
</x-layouts.public>
