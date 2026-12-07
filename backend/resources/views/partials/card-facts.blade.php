@php use App\Domain\Support\Money; @endphp
<dl class="grid grid-cols-2 gap-x-6 gap-y-4 text-sm sm:grid-cols-3">
    <div><dt class="text-muted">Joining fee</dt><dd class="mt-0.5 font-medium">{{ $product->joining_fee_paise === null ? 'Not recorded' : Money::format($product->joining_fee_paise, false) }}</dd></div>
    <div><dt class="text-muted">Annual fee</dt><dd class="mt-0.5 font-medium">{{ $product->annual_fee_paise === null ? 'Not recorded' : Money::format($product->annual_fee_paise, false) }}</dd>@if($product->annual_fee_waiver)<dd class="text-[13px] text-muted">{{ $product->annual_fee_waiver }}</dd>@endif</div>
    <div><dt class="text-muted">Forex markup</dt><dd class="mt-0.5 font-medium">{{ $product->forex_markup_bps === null ? 'Not recorded' : \App\Domain\Rewards\ComparisonEngine::bpsLabel($product->forex_markup_bps) }}</dd></div>
    <div><dt class="text-muted">Network</dt><dd class="mt-0.5 font-medium">{{ $product->network->name }}</dd></div>
    <div><dt class="text-muted">Reward programme</dt><dd class="mt-0.5 font-medium">{{ $product->programme?->name ?? 'Not recorded' }}</dd></div>
    <div><dt class="text-muted">Lounge access</dt><dd class="mt-0.5 font-medium">{{ $product->lounge_access ?: 'Not recorded' }}</dd></div>
</dl>
