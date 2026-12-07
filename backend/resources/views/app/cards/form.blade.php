<x-layouts.app :title="$card ? 'Edit card' : 'Add card'">
    <x-ui.page-header :title="$card ? 'Edit '.$card->displayName() : 'Add a card'" subtitle="Choose the card product. Do not enter your card number anywhere in TrivCash." />
    <form method="POST" action="{{ $card ? route('app.cards.update', $card) : route('app.cards.store') }}" class="card card-pad max-w-2xl space-y-5">
        @csrf
        @if($card) @method('PUT') @endif
        @if(! $card)
            <x-ui.field name="card_product_id" label="Card" type="select" required hint="Grouped by issuer. If your card is missing, contact support and we will review it.">
                <option value="">Choose a card…</option>
                @foreach($products as $issuer => $list)
                    <optgroup label="{{ $issuer }}">@foreach($list as $p)<option value="{{ $p->id }}" @selected(old('card_product_id', request('product')) == $p->id)>{{ $p->name }} ({{ $p->network->name }})@if($p->is_demo) [demo]@endif</option>@endforeach</optgroup>
                @endforeach
            </x-ui.field>
        @else
            <div><p class="label">Card</p><p class="mt-1 text-[15px]">{{ $card->cardProduct->name }}</p></div>
        @endif
        <x-ui.field name="nickname" label="Nickname (optional)" :value="$card?->nickname" maxlength="60" hint="For example 'Travel card'. Do not use numbers from your card." />
        <x-ui.field name="statement_day" label="Statement day (optional)" type="number" min="1" max="31" :value="$card?->statement_day" hint="Day of the month your statement is generated. Helps you track monthly caps." />
        <div class="flex flex-wrap gap-2">
            <button type="submit" class="btn btn-primary">{{ $card ? 'Save changes' : 'Add card' }}</button>
            <a href="{{ $card ? route('app.cards.show', $card) : route('app.cards.index') }}" class="btn btn-ghost">Cancel</a>
        </div>
    </form>
    @if($card)
        <form method="POST" action="{{ route('app.cards.destroy', $card) }}" class="mt-6 max-w-2xl" data-confirm="Remove {{ $card->displayName() }} from your wallet? Linked balances are kept." data-confirm-label="Remove card">
            @csrf @method('DELETE')
            <button type="submit" class="btn btn-danger-outline"><x-icon name="trash" class="size-4" />Remove card</button>
        </form>
    @endif
</x-layouts.app>
