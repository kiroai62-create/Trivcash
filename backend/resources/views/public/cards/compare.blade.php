<x-layouts.public title="Compare cards" description="Compare up to four credit cards side by side.">
    @php use App\Domain\Support\Money; @endphp
    <div class="container-page py-12">
        <x-ui.page-header eyebrow="Card discovery" title="Compare cards side by side" />
        <form method="GET" class="card card-pad mb-6 flex flex-col gap-3 sm:flex-row sm:items-end">
            @for($i = 0; $i < 4; $i++)
                <div class="field flex-1"><label class="label" for="cmp{{ $i }}">Card {{ $i + 1 }}</label>
                    <select id="cmp{{ $i }}" name="ids[]" class="input"><option value="">—</option>@foreach($all as $c)<option value="{{ $c->id }}" @selected(($cards[$i]->id ?? null) === $c->id)>{{ $c->issuer->name }} {{ $c->name }}</option>@endforeach</select></div>
            @endfor
            <button class="btn btn-primary">Compare</button>
        </form>
        @if($cards->isEmpty())
            <x-ui.empty icon="scale" title="Choose cards to compare">Pick up to four cards above.</x-ui.empty>
        @else
            <div class="card table-wrap">
                <table class="table">
                    <thead><tr><th scope="col" class="w-44">&nbsp;</th>@foreach($cards as $c)<th scope="col" class="normal-case tracking-normal text-ink-900"><span class="block text-xs text-muted">{{ $c->issuer->name }}</span><a href="{{ route('cards.show', $c) }}" class="text-sm">{{ $c->name }}</a>@if($c->activePlacement())<x-ui.badge type="sponsored" class="mt-1">Sponsored</x-ui.badge>@endif</th>@endforeach</tr></thead>
                    <tbody>
                        @foreach([
                            'Network' => fn ($c) => $c->network->name,
                            'Joining fee' => fn ($c) => $c->joining_fee_paise === null ? 'Not recorded' : Money::format($c->joining_fee_paise, false),
                            'Annual fee' => fn ($c) => $c->annual_fee_paise === null ? 'Not recorded' : Money::format($c->annual_fee_paise, false),
                            'Fee waiver' => fn ($c) => $c->annual_fee_waiver ?: '—',
                            'Forex markup' => fn ($c) => $c->forex_markup_bps === null ? 'Not recorded' : \App\Domain\Rewards\ComparisonEngine::bpsLabel($c->forex_markup_bps),
                            'Programme' => fn ($c) => $c->programme?->name ?? 'Not recorded',
                            'Lounge access' => fn ($c) => $c->lounge_access ?: 'Not recorded',
                            'Benefits' => fn ($c) => implode(', ', array_map(fn ($t) => ucfirst(str_replace('_', ' ', $t)), $c->tagList())) ?: '—',
                            'Verified reward rules' => fn ($c) => $c->rules->filter(fn ($r) => $r->publishedVersion)->map(fn ($r) => $r->name.': '.$r->publishedVersion->describe())->implode("\n") ?: 'None on record',
                            'Last verified' => fn ($c) => $c->last_verified_at?->format('j M Y') ?? 'Not verified',
                        ] as $label => $fn)
                            <tr><th scope="row" class="bg-white text-left text-xs normal-case tracking-normal text-muted">{{ $label }}</th>@foreach($cards as $c)<td class="whitespace-pre-line">{{ $fn($c) }}</td>@endforeach</tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="mt-4 text-sm text-muted">To see which of these earns most on a specific purchase, use the <a href="{{ route('calculator') }}">rewards calculator</a>.</p>
        @endif
    </div>
</x-layouts.public>
