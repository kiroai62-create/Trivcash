<div class="{{ ($compact ?? false) ? 'grid gap-5' : 'form-grid' }}">
    <x-ui.field name="amount" label="Purchase amount" prefix="₹" inputmode="decimal" placeholder="2499" required :value="old('amount', $defaults['amount'] ?? '')" hint="In rupees, e.g. 2499 or 2499.50" />
    <x-ui.field name="payment_method" label="How will you pay?" type="select" required>
        @foreach($methods as $m)<option value="{{ $m }}" @selected(old('payment_method', $defaults['payment_method'] ?? 'online') === $m)>{{ \App\Domain\Rewards\PaymentMethod::label($m) }}</option>@endforeach
    </x-ui.field>
    <x-ui.field name="spending_category_id" label="Category" type="select" hint="Leave blank if you're not sure; we will warn if a category bonus might apply.">
        <option value="">Not sure</option>
        @foreach($categories as $c)<option value="{{ $c->id }}" @selected(old('spending_category_id', $defaults['spending_category_id'] ?? null) == $c->id)>{{ $c->name }}</option>@endforeach
    </x-ui.field>
    <x-ui.field name="merchant_id" label="Merchant (optional)" type="select">
        <option value="">Any or not listed</option>
        @foreach($merchants as $m)<option value="{{ $m->id }}" @selected(old('merchant_id', $defaults['merchant_id'] ?? null) == $m->id)>{{ $m->name }}</option>@endforeach
    </x-ui.field>
</div>
<x-ui.checkbox name="international" label="This is an international or foreign-currency purchase" :checked="old('international')" hint="Adds the card's foreign currency markup, if recorded." />
