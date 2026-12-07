<x-layouts.public title="Credit card discovery" description="Browse Indian credit cards by issuer, network, annual fee and benefit, with reward rules and verification dates.">
    <div class="container-page py-12">
        <x-ui.page-header eyebrow="Card discovery" title="Browse cards" subtitle="Listed alphabetically or by fee. Sponsored listings are labelled and never move up the list." />
        <div class="grid gap-8 lg:grid-cols-[16rem_minmax(0,1fr)]">
            <form method="GET" action="{{ route('cards.index') }}" class="card card-pad h-fit space-y-4" role="search" aria-label="Filter cards">
                <x-ui.field name="q" label="Search" :value="$filters['q'] ?? ''" placeholder="Card or bank name" />
                <x-ui.field name="issuer" label="Issuer" type="select">
                    <option value="">All issuers</option>
                    @foreach($issuers as $i)<option value="{{ $i->id }}" @selected(($filters['issuer'] ?? null) == $i->id)>{{ $i->name }}</option>@endforeach
                </x-ui.field>
                <x-ui.field name="network" label="Network" type="select">
                    <option value="">Any network</option>
                    @foreach($networks as $n)<option value="{{ $n->key }}" @selected(($filters['network'] ?? null) === $n->key)>{{ $n->name }}</option>@endforeach
                </x-ui.field>
                <x-ui.field name="tag" label="Benefit" type="select">
                    <option value="">Any benefit</option>
                    @foreach($tags as $t)<option value="{{ $t }}" @selected(($filters['tag'] ?? null) === $t)>{{ ucfirst(str_replace('_', ' ', $t)) }}</option>@endforeach
                </x-ui.field>
                <x-ui.field name="max_fee" label="Max annual fee" type="number" min="0" step="100" prefix="₹" :value="$filters['max_fee'] ?? ''" />
                <x-ui.field name="sort" label="Sort by" type="select">
                    <option value="name" @selected(($filters['sort'] ?? 'name') === 'name')>Name</option>
                    <option value="fee" @selected(($filters['sort'] ?? '') === 'fee')>Annual fee (low to high)</option>
                </x-ui.field>
                <div class="flex gap-2"><button class="btn btn-primary flex-1">Apply</button><a href="{{ route('cards.index') }}" class="btn btn-ghost">Reset</a></div>
            </form>
            <div>
                @if($cards->isEmpty())
                    <x-ui.empty icon="card" title="No cards match these filters">Try removing a filter. Our catalogue only lists cards whose details our team has entered.</x-ui.empty>
                @else
                    <form method="GET" action="{{ route('cards.compare') }}" data-max-checked="4">
                        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                            <p class="text-sm text-muted">{{ $cards->total() }} card{{ $cards->total() === 1 ? '' : 's' }} · <span data-max-status>Select up to 4 to compare</span></p>
                            <button type="submit" class="btn btn-secondary btn-sm"><x-icon name="scale" class="size-4" />Compare selected</button>
                        </div>
                        <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                            @foreach($cards as $card)
                                @php $placement = $card->activePlacement(); @endphp
                                <li class="card flex flex-col">
                                    <div class="card-pad flex-1">
                                        <div class="flex items-start justify-between gap-2">
                                            <p class="text-xs font-medium text-muted">{{ $card->issuer->name }}</p>
                                            <div class="flex flex-wrap justify-end gap-1">
                                                @if($card->is_demo)<x-ui.badge type="demo">Demo data</x-ui.badge>@endif
                                                @if($placement)<x-ui.badge type="sponsored">{{ $placement->placement_type === 'affiliate' ? 'Affiliate link' : 'Sponsored' }}</x-ui.badge>@endif
                                            </div>
                                        </div>
                                        <h2 class="mt-1 text-base font-semibold break-anywhere"><a href="{{ route('cards.show', $card) }}" class="text-ink-900">{{ $card->name }}</a></h2>
                                        <p class="mt-1 text-sm text-muted">{{ $card->network->name }}@if($card->programme) · {{ $card->programme->name }}@endif</p>
                                        <p class="mt-3 text-sm">Annual fee: <strong>{{ $card->annual_fee_paise === null ? 'not recorded' : \App\Domain\Support\Money::format($card->annual_fee_paise, false) }}</strong></p>
                                        <div class="mt-3 flex flex-wrap gap-1">@foreach($card->tagList() as $t)<span class="badge badge-neutral">{{ ucfirst(str_replace('_', ' ', $t)) }}</span>@endforeach</div>
                                        <div class="mt-3"><x-ui.verified :at="$card->last_verified_at" /></div>
                                    </div>
                                    <div class="flex items-center justify-between border-t border-line px-5 py-3">
                                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" class="checkbox" name="ids[]" value="{{ $card->id }}" data-limited> Compare</label>
                                        <a href="{{ route('cards.show', $card) }}" class="text-sm font-medium">Details<span class="sr-only"> for {{ $card->name }}</span></a>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </form>
                    <div class="mt-6">{{ $cards->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</x-layouts.public>
