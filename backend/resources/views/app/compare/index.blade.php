<x-layouts.app title="Best card for a purchase">
    <x-ui.page-header title="Best card for a purchase" subtitle="Compare the cards in your wallet using verified rules, current offers and anything you know about your caps.">
        <x-slot:actions><a href="{{ route('app.compare.history') }}" class="btn btn-secondary"><x-icon name="clock" class="size-4" />History</a></x-slot:actions>
    </x-ui.page-header>
    @if($cards->isEmpty())
        <x-ui.empty icon="card" title="Add a card first" :action="route('app.cards.create')" action-label="Add a card">Comparisons use the cards in your wallet.</x-ui.empty>
    @else
        <form method="POST" action="{{ route('app.compare.store') }}" class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]" novalidate>
            @csrf
            <div class="card card-pad space-y-5">
                @include('partials.purchase-fields', ['defaults' => []])
                <x-ui.field name="date" label="Purchase date" type="date" :value="now()->toDateString()" hint="Used to check whether offers and rules are valid on that day." />
            </div>
            <div class="space-y-5">
                <fieldset class="card card-pad">
                    <legend class="legend -ml-1">Cards to compare</legend>
                    @error('user_card_ids')<p class="error-text mb-2">{{ $message }}</p>@enderror
                    <div class="mt-2 space-y-3">
                        @foreach($cards as $c)
                            @php $hasRules = $c->cardProduct->rules->contains(fn ($r) => $r->publishedVersion); @endphp
                            <div class="rounded-lg border border-line p-3">
                                <label class="flex items-start gap-2 text-sm font-medium"><input type="checkbox" class="checkbox mt-0.5" name="user_card_ids[]" value="{{ $c->id }}" @checked(in_array($c->id, old('user_card_ids', $cards->pluck('id')->all())))>{{ $c->displayName() }}</label>
                                @unless($hasRules)<p class="mt-1 pl-6 text-xs text-amber-800">No verified rules: will show as "cannot determine".</p>@endunless
                                <details class="mt-2 pl-6 text-sm">
                                    <summary class="cursor-pointer text-[13px] text-brand-700">Already earned this period? (optional)</summary>
                                    <div class="mt-2 grid gap-2">
                                        <x-ui.field :name="'cap_usage['.$c->id.'][points_used]'" label="Points earned this cycle" type="number" min="0" />
                                        <x-ui.field :name="'cap_usage['.$c->id.'][cashback_used]'" label="Cashback earned this cycle" prefix="₹" inputmode="decimal" />
                                    </div>
                                </details>
                            </div>
                        @endforeach
                    </div>
                </fieldset>
                <div class="card card-pad space-y-3">
                    <x-ui.checkbox name="include_user_offers" label="Include offers I added myself" :checked="true" hint="They are labelled as unverified in the result." />
                    @if($userOffers->isNotEmpty())<p class="text-xs text-muted">{{ $userOffers->count() }} saved offer{{ $userOffers->count() > 1 ? 's' : '' }}. <a href="{{ route('app.offers.index') }}#my-offers">Manage</a></p>@endif
                    <button type="submit" class="btn btn-primary w-full" data-busy-text="Comparing…"><x-icon name="scale" class="size-4" />Compare cards</button>
                </div>
            </div>
        </form>
    @endif
</x-layouts.app>
