<x-layouts.app title="Travel planner">
    <x-ui.page-header title="Cash or points?" subtitle="Compare a cash booking with a points redemption for the same trip." />
    <x-ui.alert type="info" title="Live availability is not connected" class="mb-6">Enter the cash price and the points price you see on the airline or hotel website. TrivCash does not search fares or award seats and will not invent them.</x-ui.alert>
    <form method="POST" action="{{ route('app.travel.store') }}" class="grid gap-6 lg:grid-cols-2" novalidate>
        @csrf
        <fieldset class="card card-pad space-y-4"><legend class="legend -ml-1">Trip</legend>
            <x-ui.field name="kind" label="Booking type" type="select"><option value="flight">Flight</option><option value="hotel" @selected(old('kind') === 'hotel')>Hotel</option></x-ui.field>
            <div class="form-grid">
                <x-ui.field name="origin" label="From" placeholder="e.g. BLR" maxlength="80" />
                <x-ui.field name="destination" label="To" placeholder="e.g. SIN" maxlength="80" />
                <x-ui.field name="trip_type" label="Trip" type="select"><option value="one_way">One way</option><option value="return" @selected(old('trip_type') === 'return')>Return</option></x-ui.field>
                <x-ui.field name="cabin" label="Cabin" type="select"><option value="">—</option>@foreach(['economy' => 'Economy', 'premium_economy' => 'Premium economy', 'business' => 'Business', 'first' => 'First'] as $k => $v)<option value="{{ $k }}" @selected(old('cabin') === $k)>{{ $v }}</option>@endforeach</x-ui.field>
                <x-ui.field name="depart_on" label="Departure / check-in" type="date" :min="now()->toDateString()" />
                <div data-show-when="trip_type" data-show-value="return"><x-ui.field name="return_on" label="Return / check-out" type="date" /></div>
                <x-ui.field name="travellers" label="Travellers" type="number" min="1" max="9" value="1" required />
            </div>
        </fieldset>
        <fieldset class="card card-pad space-y-4"><legend class="legend -ml-1">Prices (totals for all travellers)</legend>
            <x-ui.field name="cash_price" label="Cash price" prefix="₹" inputmode="decimal" required />
            <div class="form-grid">
                <x-ui.field name="points_required" label="Points or miles required" type="number" min="1" required />
                <x-ui.field name="taxes" label="Taxes and fees on the award" prefix="₹" inputmode="decimal" value="0" />
            </div>
            <x-ui.field name="target_programme_id" label="Airline or hotel programme" type="select"><option value="">Choose…</option>@foreach($programmes as $p)<option value="{{ $p->id }}" @selected(old('target_programme_id') == $p->id)>{{ $p->name }}</option>@endforeach</x-ui.field>
            <x-ui.field name="cash_rewards" label="Rewards you'd earn paying cash (optional)" prefix="₹" inputmode="decimal" hint="Card and airline rewards you give up by not paying cash." />
        </fieldset>
        <fieldset class="card card-pad space-y-4"><legend class="legend -ml-1">Your points</legend>
            <x-ui.checkbox name="use_saved_balances" label="Use my saved balances" :checked="true" hint="Uses the balances in your wallet if you leave the fields below blank." />
            <div class="form-grid">
                <x-ui.field name="target_balance" label="Balance in that programme" type="number" min="0" />
                <x-ui.field name="transfer_rule_id" label="Transfer from a card programme" type="select"><option value="">No transfer</option>@foreach($transfers as $t)<option value="{{ $t->id }}" @selected(old('transfer_rule_id') == $t->id)>{{ $t->fromProgramme->name }} → {{ $t->toProgramme->name }} ({{ $t->ratio_from }}:{{ $t->ratio_to }})</option>@endforeach</x-ui.field>
                <x-ui.field name="source_balance" label="Card points available to transfer" type="number" min="0" />
            </div>
        </fieldset>
        <fieldset class="card card-pad space-y-4"><legend class="legend -ml-1">Alternative value (optional)</legend>
            <p class="text-sm text-muted">What are these points worth to you if used another way, such as statement credit? Leave blank if unsure; we will not guess.</p>
            <div class="form-grid">
                <x-ui.field name="target_point_value_paise" label="Value per airline/hotel point" type="number" step="0.01" min="0" hint="In paise. 50 = ₹0.50" />
                <x-ui.field name="source_point_value_paise" label="Value per card point" type="number" step="0.01" min="0" hint="In paise." />
            </div>
            <button type="submit" class="btn btn-primary w-full" data-busy-text="Calculating…"><x-icon name="calculator" class="size-4" />Calculate</button>
        </fieldset>
    </form>
    @if($recent->isNotEmpty())
        <section class="card mt-8"><div class="card-header"><h2 class="card-title">Recent calculations</h2></div>
            <ul class="divide-y divide-line">@foreach($recent as $c)<li class="flex flex-wrap items-center justify-between gap-2 px-6 py-3 text-sm"><a href="{{ route('app.travel.show', $c) }}" class="font-medium">{{ $c->origin ?: '—' }} → {{ $c->destination ?: '—' }} · {{ $c->targetProgramme?->name ?? ucfirst($c->kind) }}</a><span class="text-muted">{{ str_replace('_', ' ', $c->verdict) }} · {{ $c->created_at->diffForHumans() }}</span></li>@endforeach</ul>
        </section>
    @endif
</x-layouts.app>
