<x-layouts.public title="Rewards calculator" description="Estimate which credit card gives the best rewards for a purchase, with the full calculation and sources.">
    <div class="container-page py-12">
        <x-ui.page-header eyebrow="Rewards calculator" title="Which card earns most on this purchase?" subtitle="Choose cards from our catalogue. Nothing you enter here is saved. Sign in to compare the cards in your own wallet with your cap usage and saved offers." />
        <div class="grid gap-8 lg:grid-cols-[minmax(0,26rem)_minmax(0,1fr)]">
            <form method="POST" action="{{ route('calculator.calculate') }}" class="card card-pad h-fit space-y-5" novalidate>
                @csrf
                @include('partials.purchase-fields', ['defaults' => [], 'compact' => true])
                <fieldset class="fieldset">
                    <legend class="legend">Cards to compare (up to 6)</legend>
                    @error('card_ids')<p class="error-text mb-2">{{ $message }}</p>@enderror
                    @if($products->isEmpty())
                        <p class="text-sm text-muted">No cards with published data yet.</p>
                    @else
                        <div class="max-h-72 space-y-2 overflow-y-auto pr-1">
                            @foreach($products as $p)
                                <label class="flex items-start gap-2 text-sm"><input type="checkbox" class="checkbox mt-0.5" name="card_ids[]" value="{{ $p->id }}" @checked(in_array($p->id, old('card_ids', request('card_ids', []))))><span>{{ $p->issuer->name }} {{ $p->name }}</span></label>
                            @endforeach
                        </div>
                    @endif
                </fieldset>
                <button type="submit" class="btn btn-primary w-full" data-busy-text="Calculating…"><x-icon name="calculator" class="size-4" />Calculate</button>
            </form>
            <div>
                @if($result)
                    @include('partials.comparison-result', ['result' => $result])
                @else
                    <x-ui.empty icon="calculator" title="Your result will appear here">We will show each card's estimated benefit, how it was calculated, what is missing and where the rules come from.</x-ui.empty>
                @endif
            </div>
        </div>
    </div>
</x-layouts.public>
