<x-layouts.app :title="$goal->title">
    @php use App\Domain\Support\Money; @endphp
    <x-ui.page-header eyebrow="Travel goal" :title="$goal->title" :subtitle="($goal->destination ?: '').($goal->target_date ? ' · by '.$goal->target_date->format('j M Y') : '')">
        <x-slot:actions><a href="{{ route('app.goals.edit', $goal) }}" class="btn btn-secondary"><x-icon name="edit" class="size-4" />Edit</a><a href="{{ route('app.travel.index') }}" class="btn btn-primary"><x-icon name="plane" class="size-4" />Check a redemption</a></x-slot:actions>
    </x-ui.page-header>
    <section class="card card-pad">@include('partials.goal-progress', ['progress' => $progress])</section>
    <section class="card mt-6"><div class="card-header"><h2 class="card-title">What counts towards it</h2></div>
        @if(empty($progress['sources']))<div class="card-pad text-sm text-muted">No balances linked. <a href="{{ route('app.goals.edit', $goal) }}">Link balances</a></div>@else
        <div class="table-wrap"><table class="table"><thead><tr><th>Programme</th><th class="text-right">Balance</th><th>Status</th><th>Ratio</th><th class="text-right">Counts as</th></tr></thead><tbody>
        @foreach($progress['sources'] as $s)<tr><td class="font-medium">{{ $s['programme'] }}</td><td class="text-right">{{ $s['balance'] === null ? '—' : Money::formatPoints($s['balance']) }}</td><td><x-ui.badge :type="$s['balance_source'] === 'stale' ? 'stale' : ($s['balance_source'] === 'connected' ? 'connected' : 'manual')">{{ $s['balance_source'] === 'manual' ? 'Entered by you' : ucfirst($s['balance_source']) }}</x-ui.badge></td><td>{{ $s['ratio'] ?? 'Direct' }}</td><td class="text-right font-medium">{{ $s['counts_as'] === null ? 'Not counted' : Money::formatPoints($s['counts_as']) }}</td></tr>@endforeach
        </tbody></table></div>@endif
    </section>
    <div class="mt-6 space-y-3">
        @if($progress['warnings'])<x-ui.alert type="warning" title="Check these"><ul class="list-disc pl-5">@foreach($progress['warnings'] as $w)<li>{{ $w }}</li>@endforeach</ul></x-ui.alert>@endif
        @if($progress['missing_data'])<x-ui.alert type="info" title="Missing information"><ul class="list-disc pl-5">@foreach($progress['missing_data'] as $m)<li>{{ $m }}</li>@endforeach</ul></x-ui.alert>@endif
        <x-ui.alert type="neutral" title="Assumptions"><ul class="list-disc pl-5">@foreach($progress['assumptions'] as $a)<li>{{ $a }}</li>@endforeach</ul></x-ui.alert>
        <p class="text-sm text-muted">Reaching a goal faster by spending more is rarely worth it. Rewards are usually small compared with interest on an unpaid balance.</p>
    </div>
</x-layouts.app>
