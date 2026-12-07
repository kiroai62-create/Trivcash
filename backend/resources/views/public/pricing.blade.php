<x-layouts.public title="Pricing" description="TrivCash plans and what each includes. Prices, taxes and renewal terms are shown before you pay.">
    <div class="container-page py-16">
        <x-ui.page-header eyebrow="Pricing" title="Plans" subtitle="Start free. Paid plans add higher limits and extra features." />
        @unless($paymentsAvailable)
            <x-ui.alert type="info" title="Paid plans are not on sale yet" class="mb-8">Payments are not enabled. You can use the free plan today. Paid plan prices shown below, if any, are not final until checkout opens.</x-ui.alert>
        @endunless
        @if($plans->isEmpty())
            <x-ui.empty icon="file" title="Plans are being finalised">The free plan is available when you create an account.</x-ui.empty>
        @else
            <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach($plans as $plan)
                    @php $price = $plan->priceBreakdown(); @endphp
                    <section class="card card-pad flex flex-col {{ $plan->is_default ? '' : 'ring-1 ring-brand-200' }}" aria-labelledby="plan-{{ $plan->id }}">
                        <h2 id="plan-{{ $plan->id }}" class="text-lg font-semibold">{{ $plan->name }}</h2>
                        <p class="mt-1 text-sm text-muted">{{ $plan->description }}</p>
                        <div class="mt-5">
                            @if($plan->isFree())
                                <p class="text-3xl font-semibold">₹0</p><p class="text-sm text-muted">No card needed</p>
                            @elseif($plan->price_paise)
                                <p class="text-3xl font-semibold tabular-nums">{{ \App\Domain\Support\Money::format($plan->price_paise, false) }}<span class="text-base font-normal text-muted"> / {{ $plan->interval }}</span></p>
                                <p class="text-sm text-muted">
                                    @if($price){{ $plan->price_includes_tax ? 'Includes' : 'Plus' }} GST ({{ \App\Domain\Rewards\ComparisonEngine::bpsLabel($plan->tax_bps) }})@if(! $plan->price_includes_tax): total {{ \App\Domain\Support\Money::format($price['total']) }}@endif @else Tax to be confirmed @endif
                                    @if($plan->trial_days) · {{ $plan->trial_days }}-day trial @endif
                                </p>
                            @else
                                <p class="text-xl font-semibold">Price to be announced</p>
                            @endif
                        </div>
                        <ul class="mt-6 flex-1 space-y-2 text-sm">
                            @foreach($features as $key => $meta)
                                @php $e = $plan->entitlements->firstWhere('feature_key', $key); $enabled = $e ? $e->enabled && ($e->limit_value === null || $e->limit_value > 0) : false; @endphp
                                <li class="flex items-start gap-2">
                                    <x-icon :name="$enabled ? 'check' : 'x'" class="mt-0.5 size-4 shrink-0 {{ $enabled ? 'text-brand-600' : 'text-slate-400' }}" />
                                    <span class="{{ $enabled ? '' : 'text-muted' }}">{{ $meta['label'] }}@if($enabled && $e?->limit_value): {{ $e->limit_value }}@elseif($enabled): unlimited @else <span class="sr-only">not included</span>@endif</span>
                                </li>
                            @endforeach
                        </ul>
                        <a href="{{ auth()->check() ? route('app.billing') : route('register') }}" class="btn {{ $plan->isFree() ? 'btn-secondary' : 'btn-primary' }} mt-6">{{ $plan->isFree() ? 'Start free' : ($paymentsAvailable && $plan->isReadyForSale() ? 'Choose '.$plan->name : 'Not available yet') }}</a>
                    </section>
                @endforeach
            </div>
        @endif
        <div class="mt-10 grid gap-4 text-sm text-muted md:grid-cols-2">
            <p>Paid plans renew automatically until cancelled. You can cancel at any time from Plan &amp; billing; you keep paid features until the end of the period you paid for. Refund requests are reviewed case by case under our <a href="{{ route('terms') }}">Terms</a>.</p>
            <p>On the mobile app, subscriptions may be offered through Google Play or the App Store, subject to their terms. Prices there can differ because of store fees and taxes.</p>
        </div>
    </div>
</x-layouts.public>
