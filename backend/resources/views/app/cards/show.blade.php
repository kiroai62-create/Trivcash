<x-layouts.app :title="$card->displayName()">
    <x-ui.page-header :eyebrow="$product->issuer->name" :title="$card->displayName()" :subtitle="$card->nickname ? $product->name : null">
        <x-slot:actions>
            <a href="{{ route('app.compare.index') }}" class="btn btn-primary"><x-icon name="scale" class="size-4" />Compare for a purchase</a>
            <a href="{{ route('app.cards.edit', $card) }}" class="btn btn-secondary"><x-icon name="edit" class="size-4" />Edit</a>
        </x-slot:actions>
    </x-ui.page-header>
    <div class="mb-5 flex flex-wrap gap-2"><x-ui.verified :at="$product->last_verified_at" :source="$product->official_url" />@if($product->is_demo)<x-ui.badge type="demo">Demo data, not a real card</x-ui.badge>@endif</div>
    <div class="grid gap-6 lg:grid-cols-3">
        <section class="card card-pad lg:col-span-2"><h2 class="mb-4 text-base font-semibold">Fees and features</h2>@include('partials.card-facts', ['product' => $product])</section>
        <section class="card card-pad">
            <h2 class="text-base font-semibold">Linked balances</h2>
            @forelse($card->loyaltyAccounts as $a)
                <div class="mt-3"><a href="{{ route('app.rewards.show', $a) }}" class="font-medium">{{ $a->label ?: $a->programme->name }}</a><p class="text-sm tabular-nums">{{ $a->balance_points === null ? '—' : number_format($a->balance_points) }} points</p><x-ui.balance-source :account="$a" /></div>
            @empty
                <p class="mt-2 text-sm text-muted">No balance linked yet.</p>
                @if($product->programme)<a href="{{ route('app.rewards.create', ['programme' => $product->reward_programme_id, 'card' => $card->id]) }}" class="btn btn-secondary btn-sm mt-3"><x-icon name="plus" class="size-4" />Add {{ $product->programme->name }} balance</a>@endif
            @endforelse
        </section>
    </div>
    <section class="card mt-6"><div class="card-header"><h2 class="card-title">Reward rules</h2></div>@include('partials.card-rules', ['product' => $product])</section>
    @if($product->benefits_summary)<section class="card card-pad mt-6"><h2 class="text-base font-semibold">Benefits summary</h2><p class="mt-2 whitespace-pre-line text-sm text-muted">{{ $product->benefits_summary }}</p></section>@endif
    @if($product->programme && $product->programme->transfersOut->isNotEmpty())
        <section class="card mt-6"><div class="card-header"><h2 class="card-title">Transfer partners</h2></div>
            <ul class="divide-y divide-line">@foreach($product->programme->transfersOut as $t)<li class="flex flex-wrap items-center justify-between gap-2 px-6 py-3 text-sm"><span class="font-medium">{{ $t->toProgramme->name }}</span><span>{{ $t->ratio_from }} : {{ $t->ratio_to }}</span><x-ui.verified :at="$t->last_verified_at" :source="$t->source_url" /></li>@endforeach</ul>
        </section>
    @endif
    @if($offers->isNotEmpty())
        <section class="mt-6"><h2 class="mb-3 text-base font-semibold">Current offers</h2><ul class="grid gap-3 sm:grid-cols-2">@foreach($offers as $o)<li class="card card-pad"><a href="{{ route('app.offers.show', $o) }}" class="font-medium">{{ $o->title }}</a><p class="text-sm text-muted">{{ $o->merchant?->name }} · ends {{ $o->ends_at?->format('j M Y') ?? '—' }}</p></li>@endforeach</ul></section>
    @endif
</x-layouts.app>
