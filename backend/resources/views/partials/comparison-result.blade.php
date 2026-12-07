{{-- Renders a ComparisonResult::toArray() payload. All text is escaped. --}}
@php
    use App\Domain\Support\Money;
    $decisionMeta = [
        'recommended' => ['success', 'Best estimated option'],
        'tentative' => ['warning', 'Tentative result. Check the details'],
        'cannot_determine' => ['danger', 'We cannot give a reliable answer'],
    ][$result['decision']] ?? ['info', 'Result'];
    $completenessBadge = fn ($c) => match ($c) {
        'complete' => ['verified', 'Complete data'],
        'partial' => ['partial', 'Partial data'],
        default => ['danger', 'Insufficient data'],
    };
    $rate = fn ($bps) => \App\Domain\Rewards\ComparisonEngine::formatRate($bps);
@endphp
<section aria-labelledby="result-heading" class="space-y-5">
    <x-ui.alert :type="$decisionMeta[0]" :title="$decisionMeta[1]">
        <span id="result-heading">{{ $result['summary'] }}</span>
    </x-ui.alert>

    <div class="flex flex-wrap gap-2 text-xs text-muted">
        <span class="badge badge-neutral">Purchase: {{ Money::format($result['input']['amount_paise']) }}</span>
        @if($result['input']['category'])<span class="badge badge-neutral">Category: {{ $result['input']['category'] }}</span>@endif
        @if($result['input']['merchant'])<span class="badge badge-neutral">Merchant: {{ $result['input']['merchant'] }}</span>@endif
        <span class="badge badge-neutral">{{ \App\Domain\Rewards\PaymentMethod::label($result['input']['payment_method']) }}</span>
        @if($result['input']['international'])<span class="badge badge-neutral">International</span>@endif
        <span class="badge badge-neutral">Engine v{{ $result['engine_version'] }} · {{ \Illuminate\Support\Carbon::parse($result['evaluated_at'])->timezone('Asia/Kolkata')->format('j M Y, H:i') }} IST</span>
    </div>

    @foreach(array_merge($result['options'], $result['other_options']) as $i => $o)
        @php
            [$cType, $cLabel] = $completenessBadge($o['completeness']);
            $isBest = $i === 0 && $result['decision'] !== 'cannot_determine' && count($result['options']) > 0;
            $ranked = $i < count($result['options']);
        @endphp
        <article class="card {{ $isBest ? 'ring-2 ring-brand-500' : '' }}" aria-label="{{ $o['card_name'] }}">
            <div class="card-header">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        @if($ranked)<span class="inline-flex size-6 items-center justify-center rounded-full bg-ink-900 text-xs font-bold text-white" aria-label="Rank {{ $i + 1 }}">{{ $i + 1 }}</span>@endif
                        <h3 class="card-title break-anywhere">{{ $o['card_name'] }}</h3>
                        @if($isBest)<x-ui.badge type="brand" icon="check">Top estimate</x-ui.badge>@endif
                    </div>
                    <p class="card-subtitle">{{ $o['issuer_name'] }} · {{ strtoupper($o['network']) }}@if($o['programme']) · {{ $o['programme'] }}@endif</p>
                </div>
                <div class="text-right">
                    @if($o['effective_benefit_paise'] !== null)
                        <p class="text-2xl font-semibold tabular-nums {{ $o['effective_benefit_paise'] < 0 ? 'text-red-700' : 'text-ink-900' }}">{{ Money::format($o['effective_benefit_paise']) }}</p>
                        <p class="text-xs text-muted">estimated benefit · {{ $rate($o['effective_rate_bps']) }}</p>
                    @else
                        <p class="text-base font-semibold text-ink-700">Cannot be valued</p>
                        <p class="text-xs text-muted">see missing data below</p>
                    @endif
                </div>
            </div>
            <div class="card-pad space-y-4">
                <div class="flex flex-wrap gap-2">
                    <x-ui.badge :type="$cType">{{ $cLabel }}</x-ui.badge>
                    @if($o['status'] === 'no_reward')<x-ui.badge type="neutral" icon="info">No rewards on this purchase</x-ui.badge>@endif
                    @if($o['status'] === 'cannot_determine')<x-ui.badge type="danger">Cannot determine</x-ui.badge>@endif
                    @if(($o['points_value_paise'] ?? 0) > 0)<x-ui.badge type="estimate">Points value is an estimate</x-ui.badge>@endif
                </div>

                @if($o['breakdown'])
                    <div>
                        <h4 class="text-sm font-semibold">How we calculated this</h4>
                        <div class="mt-2">
                            @foreach($o['breakdown'] as $line)
                                <div class="line-item">
                                    <div class="min-w-0">
                                        <p class="font-medium text-ink-900 break-anywhere">{{ $line['label'] }}</p>
                                        @isset($line['detail'])<p class="text-[13px] text-muted break-anywhere">{{ $line['detail'] }}</p>@endisset
                                    </div>
                                    <p class="shrink-0 text-right tabular-nums">
                                        @isset($line['points'])<span class="block">{{ Money::formatPoints($line['points']) }} pts</span>@endisset
                                        @isset($line['amount_paise'])<span class="block {{ $line['amount_paise'] < 0 ? 'text-red-700' : '' }}">{{ Money::format($line['amount_paise']) }}</span>@endisset
                                    </p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @foreach([['reasons', 'Why', 'info', 'neutral'], ['missing_data', 'Missing information', 'alert', 'warning'], ['warnings', 'Warnings', 'alert', 'warning'], ['assumptions', 'Assumptions', 'info', 'info']] as [$key, $label, $icon, $type])
                    @if(! empty($o[$key]))
                        <x-ui.alert :type="$type" :title="$label">
                            <ul class="list-disc space-y-1 pl-5">@foreach($o[$key] as $item)<li>{{ $item }}</li>@endforeach</ul>
                        </x-ui.alert>
                    @endif
                @endforeach

                @if($o['rejected_offers'])
                    <details class="text-sm">
                        <summary class="cursor-pointer font-medium">Offers that do not apply ({{ count($o['rejected_offers']) }})</summary>
                        <ul class="mt-2 space-y-1 pl-5 text-muted">@foreach($o['rejected_offers'] as $r)<li><span class="text-ink-900">{{ $r['title'] }}</span>: {{ $r['reason'] }}</li>@endforeach</ul>
                    </details>
                @endif

                @if($o['sources'])
                    <div class="border-t border-line pt-3">
                        <h4 class="text-xs font-semibold uppercase tracking-wide text-muted">Sources</h4>
                        <ul class="mt-2 space-y-1.5 text-sm">
                            @foreach($o['sources'] as $s)
                                <li class="flex flex-wrap items-center gap-2">
                                    <span class="break-anywhere">{{ $s['label'] }}</span>
                                    @if($s['last_verified_at'])
                                        <x-ui.badge :type="$s['stale'] ? 'stale' : 'verified'">{{ $s['stale'] ? 'Last checked' : 'Verified' }} {{ \Illuminate\Support\Carbon::parse($s['last_verified_at'])->format('j M Y') }}</x-ui.badge>
                                    @endif
                                    @if($s['url'])<a href="{{ $s['url'] }}" target="_blank" rel="noopener noreferrer nofollow" class="inline-flex items-center gap-1 text-xs">Official source<x-icon name="external" class="size-3" /><span class="sr-only">(opens in a new tab)</span></a>@endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </article>
    @endforeach

    <x-ui.alert type="neutral" title="Before you pay">
        <ul class="list-disc space-y-1 pl-5">
            @foreach($result['warnings'] as $w)<li>{{ $w }}</li>@endforeach
            <li>Offers can run out, have per-card limits, or need a specific checkout flow. Check the offer page at checkout.</li>
            <li>TrivCash does not receive payment from issuers for these rankings.</li>
        </ul>
    </x-ui.alert>
</section>
