<x-layouts.app title="Cash or points result">
    @php use App\Domain\Support\Money; $r = $result; @endphp
    <x-ui.page-header title="Cash or points?" :subtitle="trim(($calc->origin ?: '').' → '.($calc->destination ?: ''), ' →').($calc->depart_on ? ' · '.$calc->depart_on->format('j M Y') : '').' · '.$calc->travellers.' traveller'.($calc->travellers > 1 ? 's' : '')">
        <x-slot:actions><a href="{{ route('app.travel.index') }}" class="btn btn-secondary">New calculation</a></x-slot:actions>
    </x-ui.page-header>
    @php $verdict = ['points_look_better' => ['success', 'Using points looks better on these numbers'], 'cash_looks_better' => ['warning', 'Paying cash looks better on these numbers'], 'close' => ['info', 'It is close'], 'cannot_determine' => ['neutral', 'Not enough information to compare fully']][$r['verdict']]; @endphp
    <x-ui.alert :type="$verdict[0]" :title="$verdict[1]" class="mb-6">This is an estimate from the figures entered on {{ $calc->created_at->format('j M Y') }}. <x-ui.badge type="manual">Manually entered prices</x-ui.badge> <x-ui.badge type="unavailable">Live availability not connected</x-ui.badge></x-ui.alert>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-ui.stat label="Cash booking: you pay" :value="Money::format($r['cash_option']['out_of_pocket_paise'])" />
        <x-ui.stat label="Points booking: you pay" :value="Money::format($r['points_option']['out_of_pocket_paise'])" :hint="'+ '.Money::formatPoints($r['points_option']['points_required']).' points'" />
        <x-ui.stat label="Implied value per point" :value="$r['implied_value_paise_per_point'] === null ? '—' : $r['implied_value_paise_per_point'].' paise'" :hint="$r['implied_value_paise_per_source_point'] ? $r['implied_value_paise_per_source_point'].' paise per card point' : null" />
        <x-ui.stat label="Estimated benefit vs alternative" :value="Money::format($r['estimated_benefit_paise'])" :hint="$r['estimated_benefit_paise'] === null ? 'Needs alternative value of points' : 'Not guaranteed savings'" />
    </div>
    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="card card-pad"><h2 class="text-base font-semibold">Breakdown</h2>
            <div class="mt-3">
                <div class="line-item"><span>Cash price</span><span class="tabular-nums">{{ Money::format($r['cash_option']['out_of_pocket_paise']) }}</span></div>
                <div class="line-item"><span>Award taxes and fees</span><span class="tabular-nums">− {{ Money::format($r['points_option']['taxes_and_fees_paise']) }}</span></div>
                <div class="line-item"><span>Transfer fee</span><span class="tabular-nums">{{ $r['points_option']['transfer_fee_paise'] === null ? 'Unknown' : '− '.Money::format($r['points_option']['transfer_fee_paise']) }}</span></div>
                <div class="line-item font-medium"><span>Cash saved by using points</span><span class="tabular-nums">{{ Money::format($r['cash_saved_paise']) }}</span></div>
                <div class="line-item"><span>Rewards forgone by not paying cash</span><span class="tabular-nums">− {{ Money::format($r['rewards_forgone_paise']) }}</span></div>
                <div class="line-item"><span>Points' alternative value</span><span class="tabular-nums">{{ $r['points_alternative_value_paise'] === null ? 'Not provided' : '− '.Money::format($r['points_alternative_value_paise']) }}</span></div>
                <div class="line-item font-semibold"><span>Estimated benefit</span><span class="tabular-nums">{{ Money::format($r['estimated_benefit_paise']) }}</span></div>
            </div>
        </section>
        <section class="card card-pad"><h2 class="text-base font-semibold">Points needed</h2>
            <div class="mt-3">
                <div class="line-item"><span>Points required</span><span class="tabular-nums">{{ Money::formatPoints($r['points_option']['points_required']) }}</span></div>
                <div class="line-item"><span>From your {{ $r['programme_name'] ?? 'programme' }} balance</span><span class="tabular-nums">{{ Money::formatPoints($r['points_option']['target_points_from_balance']) }}</span></div>
                @if($r['transfer'])
                    <div class="line-item"><span>Transfer {{ $r['transfer']['from_programme'] }} → {{ $r['transfer']['to_programme'] }} at {{ $r['transfer']['ratio'] }}</span><span class="tabular-nums">{{ Money::formatPoints($r['transfer']['source_points_to_transfer']) }} → {{ Money::formatPoints($r['transfer']['target_points_received']) }}</span></div>
                    <div class="line-item"><span>Estimated transfer time</span><span>{{ $r['transfer']['estimated_time'] ?? 'Unknown' }}</span></div>
                    <div class="line-item"><span>Rule source</span><span><x-ui.verified :at="$r['transfer']['last_verified_at'] ? \Illuminate\Support\Carbon::parse($r['transfer']['last_verified_at']) : null" :source="$r['transfer']['source_url']" /></span></div>
                @endif
                <div class="line-item font-semibold"><span>Shortfall</span><span class="tabular-nums">@if($r['gap']['has_shortfall']){{ $r['gap']['source_shortfall'] ? Money::formatPoints($r['gap']['source_shortfall']).' card points' : Money::formatPoints($r['gap']['target_shortfall']).' points' }}@elseif($r['gap']['target_shortfall'] === null && $r['gap']['source_shortfall'] === null) Unknown @else None @endif</span></div>
            </div>
            @if($r['programme_link'])<a href="{{ $r['programme_link'] }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary mt-4">Check on {{ $r['programme_name'] }} website<x-icon name="external" class="size-4" /></a>@endif
        </section>
    </div>
    <div class="mt-6 space-y-3">
        @if($r['warnings'])<x-ui.alert type="warning" title="Before you transfer or book"><ul class="list-disc space-y-1 pl-5">@foreach($r['warnings'] as $w)<li>{{ $w }}</li>@endforeach</ul></x-ui.alert>@endif
        @if($r['missing_data'])<x-ui.alert type="info" title="Missing information"><ul class="list-disc space-y-1 pl-5">@foreach($r['missing_data'] as $m)<li>{{ $m }}</li>@endforeach</ul></x-ui.alert>@endif
        <x-ui.alert type="neutral" title="Assumptions"><ul class="list-disc space-y-1 pl-5">@foreach($r['assumptions'] as $a)<li>{{ $a }}</li>@endforeach</ul></x-ui.alert>
    </div>
</x-layouts.app>
