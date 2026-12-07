@php
    use App\Domain\Support\Money;
    $v = $version;
    $rupees = fn ($p) => $p ? Money::toRupeeString((int) $p) : '';
@endphp
<div class="form-grid">
    <x-ui.field name="type" label="Rule type" type="select" required>@foreach($types as $k => $label)<option value="{{ $k }}" @selected(old('type', $v->type) === $k)>{{ $label }}</option>@endforeach</x-ui.field>
    <x-ui.field name="spending_category_id" label="Category (blank = any)" type="select"><option value="">—</option>@foreach($categories as $c)<option value="{{ $c->id }}" @selected(old('spending_category_id', $v->spending_category_id) == $c->id)>{{ $c->name }}</option>@endforeach</x-ui.field>
    <x-ui.field name="merchant_id" label="Merchant (blank = any)" type="select"><option value="">—</option>@foreach($merchants as $m)<option value="{{ $m->id }}" @selected(old('merchant_id', $v->merchant_id) == $m->id)>{{ $m->name }}</option>@endforeach</x-ui.field>
    <div data-show-when="type" data-show-value="base_earn,accelerated_earn" class="grid grid-cols-2 gap-3 sm:col-span-1">
        <x-ui.field name="earn_points" label="Points" type="number" min="0" :value="$v->earn_points" />
        <x-ui.field name="per_spend" label="per ₹ spent" prefix="₹" inputmode="decimal" :value="$rupees($v->per_spend_paise)" />
    </div>
    <div data-show-when="type" data-show-value="cashback"><x-ui.field name="cashback_percent" label="Cashback %" type="number" step="0.01" min="0" max="100" :value="$v->cashback_bps ? $v->cashback_bps / 100 : ''" /></div>
    <x-ui.field name="min_transaction" label="Minimum transaction" prefix="₹" inputmode="decimal" :value="$rupees($v->min_transaction_paise)" />
    <x-ui.field name="cap_period" label="Cap period" type="select">@foreach($capPeriods as $p)<option value="{{ $p }}" @selected(old('cap_period', $v->cap_period) === $p)>{{ ucfirst(str_replace('_', ' ', $p)) }}</option>@endforeach</x-ui.field>
    <x-ui.field name="cap_points" label="Cap (points)" type="number" min="1" :value="$v->cap_points" />
    <x-ui.field name="cap_cashback" label="Cap (cashback ₹)" prefix="₹" inputmode="decimal" :value="$rupees($v->cap_cashback_paise)" />
    <x-ui.field name="effective_from" label="Effective from" type="date" :value="$v->effective_from?->toDateString()" />
    <x-ui.field name="effective_to" label="Effective to" type="date" :value="$v->effective_to?->toDateString()" />
    <x-ui.field name="source_url" label="Official source URL" type="url" :value="$v->source_url" hint="Required before review." />
    <x-ui.field name="last_verified_at" label="Verified against source at" type="datetime-local" :value="$v->last_verified_at?->format('Y-m-d\TH:i')" hint="Required before review." />
    <fieldset class="fieldset sm:col-span-2"><legend class="legend">Only for these payment methods (blank = all)</legend><div class="flex flex-wrap gap-4">@foreach($methods as $m)<label class="flex items-center gap-2 text-sm"><input type="checkbox" class="checkbox" name="payment_methods[]" value="{{ $m }}" @checked(in_array($m, old('payment_methods', $v->payment_methods ?? [])))>{{ \App\Domain\Rewards\PaymentMethod::label($m) }}</label>@endforeach</div></fieldset>
    <fieldset class="fieldset sm:col-span-2"><legend class="legend">Excluded payment methods</legend><div class="flex flex-wrap gap-4">@foreach($methods as $m)<label class="flex items-center gap-2 text-sm"><input type="checkbox" class="checkbox" name="excluded_payment_methods[]" value="{{ $m }}" @checked(in_array($m, old('excluded_payment_methods', $v->excluded_payment_methods ?? [])))>{{ \App\Domain\Rewards\PaymentMethod::label($m) }}</label>@endforeach</div></fieldset>
    <x-ui.checkbox name="stacks_with_base" label="Earned in addition to the base rate" :checked="old('stacks_with_base', $v->stacks_with_base)" />
    <x-ui.checkbox name="international_only" label="Applies to international spends only" :checked="old('international_only', $v->international_only)" />
    <div class="sm:col-span-2"><x-ui.field name="notes" label="Notes (internal and shown nowhere to users)" type="textarea" rows="3" :value="$v->notes" /></div>
    <div class="sm:col-span-2"><x-ui.field name="change_summary" label="What changed in this version" :value="$v->change_summary" /></div>
</div>
