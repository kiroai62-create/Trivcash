<x-layouts.app title="My cards">
    <x-ui.page-header title="My cards" subtitle="Cards you hold. TrivCash stores only which product you have, never the card number.">
        <x-slot:actions><a href="{{ route('app.cards.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" />Add card</a></x-slot:actions>
    </x-ui.page-header>
    @if($cards->isEmpty())
        <x-ui.empty icon="card" title="No cards yet" :action="route('app.cards.create')" action-label="Add a card">Add the cards you use so TrivCash can compare them for your purchases.</x-ui.empty>
    @else
        <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach($cards as $card)
                @php $p = $card->cardProduct; $rules = $p->rules->filter(fn ($r) => $r->publishedVersion); @endphp
                <li class="card flex flex-col">
                    <div class="card-pad flex-1">
                        <p class="text-xs text-muted">{{ $p->issuer->name }} · {{ $p->network->name }}</p>
                        <h2 class="mt-1 text-base font-semibold break-anywhere"><a href="{{ route('app.cards.show', $card) }}" class="text-ink-900">{{ $card->displayName() }}</a></h2>
                        @if($card->nickname)<p class="text-sm text-muted">{{ $p->name }}</p>@endif
                        <div class="mt-3 flex flex-wrap gap-2">
                            @if($rules->isEmpty())<x-ui.badge type="unverified">No verified rules</x-ui.badge>@else<x-ui.badge type="verified">{{ $rules->count() }} verified rule{{ $rules->count() > 1 ? 's' : '' }}</x-ui.badge>@endif
                            @if($p->is_demo)<x-ui.badge type="demo">Demo data</x-ui.badge>@endif
                            @if($p->status === 'discontinued')<x-ui.badge type="warning">Discontinued product</x-ui.badge>@endif
                        </div>
                    </div>
                    <div class="flex items-center justify-between border-t border-line px-5 py-3">
                        <a href="{{ route('app.cards.show', $card) }}" class="text-sm font-medium">View benefits</a>
                        <a href="{{ route('app.cards.edit', $card) }}" class="btn btn-ghost btn-sm"><x-icon name="edit" class="size-4" />Edit</a>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts.app>
