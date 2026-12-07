<x-layouts.app title="Plan and billing">
    @php use App\Domain\Support\Money; @endphp
    <x-ui.page-header title="Plan and billing" />
    <div class="grid gap-6 lg:grid-cols-3">
        <section class="card card-pad">
            <p class="stat-label">Current plan</p>
            <p class="stat-value">{{ $plan?->name ?? 'Free' }}</p>
            @if($subscription)
                <p class="mt-2 text-sm">Status: <strong>{{ ucfirst(str_replace('_', ' ', $subscription->status)) }}</strong></p>
                @if($subscription->current_period_end)<p class="text-sm">{{ $subscription->cancel_at_period_end ? 'Ends' : 'Renews' }} on <strong>{{ $subscription->current_period_end->format('j M Y') }}</strong></p>@endif
                @if(! $subscription->cancel_at_period_end)
                    <form method="POST" action="{{ route('app.billing.cancel') }}" class="mt-4" data-confirm="Cancel your subscription? You keep paid features until the end of the current period." data-confirm-label="Cancel subscription">@csrf<button class="btn btn-danger-outline btn-sm">Cancel subscription</button></form>
                @endif
            @endif
        </section>
        <section class="card lg:col-span-2"><div class="card-header"><h2 class="card-title">What your plan includes</h2></div>
            <ul class="grid gap-x-6 gap-y-2 p-6 text-sm sm:grid-cols-2">@foreach($entitlements as $e)<li class="flex gap-2"><x-icon :name="$e['enabled'] && $e['limit'] !== 0 ? 'check' : 'x'" class="mt-0.5 size-4 {{ $e['enabled'] ? 'text-brand-600' : 'text-slate-400' }}" />{{ $e['label'] }}@if($e['enabled']): {{ $e['limit'] === null ? 'unlimited' : $e['limit'] }}@else <span class="sr-only">not included</span>@endif</li>@endforeach</ul>
        </section>
    </div>
    <section class="mt-8" aria-labelledby="plans-h">
        <h2 id="plans-h" class="mb-3 text-lg font-semibold">Plans</h2>
        @unless($paymentsAvailable)<x-ui.alert type="info" class="mb-4">Paid plans are not on sale yet because payments are not enabled. No payment can be taken.</x-ui.alert>@endunless
        <div class="grid gap-4 md:grid-cols-3">
            @foreach($plans as $p)
                @php $price = $p->priceBreakdown(); @endphp
                <div class="card card-pad flex flex-col">
                    <h3 class="font-semibold">{{ $p->name }}</h3><p class="mt-1 flex-1 text-sm text-muted">{{ $p->description }}</p>
                    @if(! $p->isFree() && $p->isReadyForSale() && $paymentsAvailable && $price)
                        <dl class="mt-4 space-y-1 text-sm">
                            <div class="flex justify-between"><dt>Price</dt><dd class="tabular-nums">{{ Money::format($price['base']) }}</dd></div>
                            <div class="flex justify-between"><dt>GST ({{ \App\Domain\Rewards\ComparisonEngine::bpsLabel($p->tax_bps) }})</dt><dd class="tabular-nums">{{ Money::format($price['tax']) }}</dd></div>
                            <div class="flex justify-between font-semibold"><dt>Total per {{ $p->interval }}</dt><dd class="tabular-nums">{{ Money::format($price['total']) }}</dd></div>
                        </dl>
                        <form method="POST" action="{{ route('app.billing.checkout', $p) }}" class="mt-4 space-y-3">
                            @csrf
                            <x-ui.checkbox name="accept_renewal_terms" :id="'renew-'.$p->id" label="I understand this renews every {{ $p->interval }} until I cancel" required />
                            <button class="btn btn-primary w-full">Continue to secure payment</button>
                            <p class="text-xs text-muted">You will be taken to our payment provider's page. TrivCash never sees your card details.</p>
                        </form>
                    @elseif($plan?->is($p))
                        <p class="mt-4 text-sm font-medium text-brand-700">Your current plan</p>
                    @else
                        <p class="mt-4 text-sm text-muted">{{ $p->isFree() ? 'Included by default' : 'Not available for purchase yet' }}</p>
                    @endif
                </div>
            @endforeach
        </div>
    </section>
    <section class="card mt-8"><div class="card-header"><h2 class="card-title">Payment history</h2></div>
        @if($payments->isEmpty())<div class="card-pad text-sm text-muted">No payments.</div>@else
        <div class="table-wrap"><table class="table"><thead><tr><th>Date</th><th>Receipt</th><th class="text-right">Amount</th><th class="text-right">Of which GST</th><th>Status</th></tr></thead><tbody>
        @foreach($payments as $pay)<tr><td>{{ $pay->paid_at?->format('j M Y') ?? $pay->created_at->format('j M Y') }}</td><td class="font-mono text-xs">{{ $pay->receipt_number ?? '—' }}</td><td class="text-right">{{ Money::format($pay->amount_paise) }}</td><td class="text-right">{{ Money::format($pay->tax_paise) }}</td><td>{{ ucfirst($pay->status) }}</td></tr>@endforeach
        </tbody></table></div>
        <form method="POST" action="{{ route('app.billing.refund') }}" class="card-pad space-y-3 border-t border-line">
            @csrf
            <h3 class="font-semibold">Request a refund</h3>
            <x-ui.field name="payment_id" label="Payment" type="select" required>@foreach($payments->where('status', 'captured') as $pay)<option value="{{ $pay->id }}">{{ $pay->receipt_number }} · {{ Money::format($pay->amount_paise) }}</option>@endforeach</x-ui.field>
            <x-ui.field name="reason" label="Reason" type="textarea" rows="3" required maxlength="2000" />
            <button class="btn btn-secondary">Submit refund request</button>
        </form>
        @endif
    </section>
    @if($refunds->isNotEmpty())
        <section class="card mt-6"><div class="card-header"><h2 class="card-title">Refund requests</h2></div><ul class="divide-y divide-line">@foreach($refunds as $r)<li class="flex justify-between px-6 py-3 text-sm"><span>{{ $r->created_at->format('j M Y') }}</span><span>{{ ucfirst($r->status) }}</span></li>@endforeach</ul></section>
    @endif
</x-layouts.app>
