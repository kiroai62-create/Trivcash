<x-layouts.app :title="$account->label ?: $account->programme->name">
    <x-ui.page-header :eyebrow="ucfirst($account->programme->type).' programme'" :title="$account->label ?: $account->programme->name">
        <x-slot:actions><a href="{{ route('app.rewards.edit', $account) }}" class="btn btn-primary"><x-icon name="edit" class="size-4" />Update balance</a></x-slot:actions>
    </x-ui.page-header>
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="card card-pad">
            <p class="stat-label">Balance</p>
            <p class="stat-value">{{ $account->balance_points === null ? '—' : number_format($account->balance_points) }}</p>
            <div class="mt-2"><x-ui.balance-source :account="$account" /></div>
            @if($account->expiry_date)<p class="mt-3 text-sm">{{ $account->expiring_points ? number_format($account->expiring_points).' points expire' : 'Expiry' }} on <strong>{{ $account->expiry_date->format('j M Y') }}</strong>@if($account->expiry_reminder) · reminder on @endif</p>@endif
            @if($account->programme->website_url)<a href="{{ $account->programme->website_url }}" class="mt-3 inline-flex items-center gap-1 text-sm" target="_blank" rel="noopener noreferrer">Check official balance<x-icon name="external" class="size-3.5" /></a>@endif
        </div>
        <section class="card lg:col-span-2">
            <div class="card-header"><h2 class="card-title">Balance history</h2><p class="card-subtitle">Entries you have made</p></div>
            @if($account->entries->isEmpty())
                <div class="card-pad text-sm text-muted">No history yet.</div>
            @else
                <div class="table-wrap"><table class="table table-compact"><thead><tr><th>Date</th><th class="text-right">Balance</th><th class="text-right">Change</th><th>Source</th><th>Note</th></tr></thead><tbody>
                @foreach($account->entries as $e)<tr><td>{{ $e->recorded_on->format('j M Y') }}</td><td class="text-right">{{ number_format($e->balance_after) }}</td><td class="text-right {{ ($e->delta ?? 0) < 0 ? 'text-red-700' : '' }}">{{ $e->delta === null ? '—' : ($e->delta > 0 ? '+' : '').number_format($e->delta) }}</td><td><x-ui.badge type="manual">{{ $e->source === 'manual' ? 'You' : ucfirst($e->source) }}</x-ui.badge></td><td class="text-sm text-muted break-anywhere">{{ $e->note }}</td></tr>@endforeach
                </tbody></table></div>
            @endif
        </section>
    </div>
    @if($account->programme->transfersOut->isNotEmpty())
        <section class="card mt-6"><div class="card-header"><h2 class="card-title">Where these points can go</h2></div>
            <ul class="divide-y divide-line">@foreach($account->programme->transfersOut as $t)<li class="flex flex-wrap items-center justify-between gap-2 px-6 py-3 text-sm"><span class="font-medium">{{ $t->toProgramme->name }}</span><span>{{ $t->ratio_from }} : {{ $t->ratio_to }} @if($account->balance_points)· your balance ≈ {{ number_format($t->toData()->targetFor($account->balance_points)) }} {{ $t->toProgramme->name }} points @endif</span><x-ui.verified :at="$t->last_verified_at" :source="$t->source_url" /></li>@endforeach</ul>
            <p class="px-6 pb-4 text-xs text-muted">Conversions use today's recorded ratios, minimums and multiples, and are usually irreversible.</p>
        </section>
    @endif
</x-layouts.app>
