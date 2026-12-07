<x-layouts.app title="Dashboard">
    @php use App\Domain\Support\Money; @endphp
    <x-ui.page-header :title="'Hello, '.\Illuminate\Support\Str::of($user->name)->before(' ')" subtitle="Your cards, balances and plans in one place.">
        <x-slot:actions>
            <a href="{{ route('app.compare.index') }}" class="btn btn-primary"><x-icon name="scale" class="size-4" />Find the best card</a>
            <a href="{{ route('app.travel.index') }}" class="btn btn-secondary"><x-icon name="plane" class="size-4" />Plan travel</a>
        </x-slot:actions>
    </x-ui.page-header>

    @if($cards->isEmpty())
        <x-ui.empty icon="card" title="Add your first card" :action="route('app.cards.create')" action-label="Add a card">Choose your card from our list. You don't need the card number. Once it is in your wallet you can compare it for purchases.</x-ui.empty>
    @else
        <div class="space-y-3">
            @if($expiring->isNotEmpty())
                <x-ui.alert type="warning" title="Points expiring soon">
                    <ul class="list-disc pl-5">@foreach($expiring as $a)<li><a href="{{ route('app.rewards.show', $a) }}">{{ $a->label ?: $a->programme->name }}</a>: {{ $a->expiring_points ? Money::formatPoints($a->expiring_points).' points' : 'points' }} expire on {{ $a->expiry_date->format('j M Y') }} (as you entered it).</li>@endforeach</ul>
                </x-ui.alert>
            @endif
            @if($staleBalances->isNotEmpty())
                <x-ui.alert type="info" title="Some balances may be out of date">{{ $staleBalances->count() }} balance{{ $staleBalances->count() > 1 ? 's were' : ' was' }} last updated more than {{ \App\Models\LoyaltyAccount::STALE_DAYS }} days ago. <a href="{{ route('app.rewards.index') }}">Update balances</a></x-ui.alert>
            @endif
            @if($cardsWithoutRules->isNotEmpty())
                <x-ui.alert type="neutral" title="Limited data for some cards">{{ $cardsWithoutRules->map(fn ($c) => $c->displayName())->implode(', ') }}: TrivCash has no current verified reward rules, so {{ $cardsWithoutRules->count() > 1 ? 'these cards' : 'this card' }} cannot be ranked in comparisons yet.</x-ui.alert>
            @endif
        </div>
    @endif

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="card lg:col-span-2" aria-labelledby="balances-h">
            <div class="card-header">
                <div><h2 id="balances-h" class="card-title">Points and miles</h2><p class="card-subtitle">Each programme is shown separately; points from different programmes are not interchangeable.</p></div>
                <a href="{{ route('app.rewards.create') }}" class="btn btn-secondary btn-sm"><x-icon name="plus" class="size-4" />Add balance</a>
            </div>
            @if($accounts->isEmpty())
                <div class="card-pad"><p class="text-sm text-muted">No balances yet. <a href="{{ route('app.rewards.create') }}">Add a balance</a> to track it and use it in travel planning.</p></div>
            @else
                <ul class="divide-y divide-line">
                    @foreach($accounts->take(6) as $a)
                        <li class="flex flex-col gap-2 px-5 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                            <div class="min-w-0"><a href="{{ route('app.rewards.show', $a) }}" class="font-medium text-ink-900 break-anywhere">{{ $a->label ?: $a->programme->name }}</a><p class="text-xs text-muted">{{ ucfirst($a->programme->type) }} programme</p></div>
                            <div class="flex flex-wrap items-center gap-2 sm:justify-end"><span class="text-lg font-semibold tabular-nums">{{ $a->balance_points === null ? '—' : Money::formatPoints($a->balance_points) }}</span><x-ui.balance-source :account="$a" /></div>
                        </li>
                    @endforeach
                </ul>
                @if($accounts->count() > 6)<div class="border-t border-line px-6 py-3 text-sm"><a href="{{ route('app.rewards.index') }}">View all {{ $accounts->count() }} balances</a></div>@endif
            @endif
        </section>

        <section class="card" aria-labelledby="cards-h">
            <div class="card-header"><h2 id="cards-h" class="card-title">My cards</h2><a href="{{ route('app.cards.create') }}" class="btn btn-ghost btn-sm"><x-icon name="plus" class="size-4" /><span class="sr-only">Add card</span></a></div>
            @if($cards->isEmpty())
                <div class="card-pad text-sm text-muted">No cards yet.</div>
            @else
                <ul class="divide-y divide-line">
                    @foreach($cards as $c)
                        <li class="px-5 py-3"><a href="{{ route('app.cards.show', $c) }}" class="font-medium text-ink-900 break-anywhere">{{ $c->displayName() }}</a><p class="text-xs text-muted">{{ $c->cardProduct->issuer->name }} · {{ $c->cardProduct->network->name }}</p></li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="card lg:col-span-2" aria-labelledby="goals-h">
            <div class="card-header"><h2 id="goals-h" class="card-title">Travel goals</h2><a href="{{ route('app.goals.create') }}" class="btn btn-secondary btn-sm"><x-icon name="plus" class="size-4" />New goal</a></div>
            @if($goals->isEmpty())
                <div class="card-pad text-sm text-muted">Set a target such as "Return flight to Singapore" and track progress from your balances.</div>
            @else
                <ul class="divide-y divide-line">
                    @foreach($goals as $g)
                        <li class="px-5 py-4 sm:px-6">
                            <div class="flex items-center justify-between gap-3"><a href="{{ route('app.goals.show', $g['goal']) }}" class="font-medium text-ink-900">{{ $g['goal']->title }}</a><span class="text-sm tabular-nums text-muted">{{ $g['progress']['progress_percent'] }}%</span></div>
                            <x-ui.progress class="mt-2" :value="$g['progress']['progress_percent']" :label="'Progress for '.$g['goal']->title" />
                            <p class="mt-1.5 text-xs text-muted">{{ Money::formatPoints($g['progress']['available_points']) }} of {{ Money::formatPoints($g['progress']['target_points']) }} {{ $g['progress']['target_programme'] }} points available @if($g['progress']['missing_data'])· some balances missing @endif</p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="card" aria-labelledby="rem-h">
            <div class="card-header"><h2 id="rem-h" class="card-title">Upcoming reminders</h2></div>
            @if($reminders->isEmpty())
                <div class="card-pad text-sm text-muted">No reminders. Turn on expiry reminders when you add a balance.</div>
            @else
                <ul class="divide-y divide-line">@foreach($reminders as $r)<li class="flex gap-3 px-5 py-3"><x-icon name="clock" class="mt-0.5 size-4 shrink-0 text-muted" /><div><p class="text-sm">{{ $r->title }}</p><p class="text-xs text-muted">{{ $r->remind_on->format('j M Y') }}</p></div></li>@endforeach</ul>
            @endif
        </section>

        <section class="card lg:col-span-2" aria-labelledby="recent-h">
            <div class="card-header"><h2 id="recent-h" class="card-title">Recent comparisons</h2><a href="{{ route('app.compare.history') }}" class="text-sm">View all</a></div>
            @if($recent->isEmpty())
                <div class="card-pad text-sm text-muted">Your purchase comparisons will appear here.</div>
            @else
                <ul class="divide-y divide-line">@foreach($recent as $c)<li class="flex flex-wrap items-center justify-between gap-2 px-5 py-3 sm:px-6"><a href="{{ route('app.compare.show', $c) }}" class="text-sm font-medium text-ink-900">{{ Money::format($c->amount_paise) }} · {{ \App\Domain\Rewards\PaymentMethod::label($c->payment_method) }}</a><span class="text-xs text-muted">{{ $c->bestCard?->name ?? ($c->decision === 'cannot_determine' ? 'No reliable answer' : '—') }} · {{ $c->created_at->diffForHumans() }}</span></li>@endforeach</ul>
            @endif
        </section>

        <section class="card" aria-labelledby="offers-h">
            <div class="card-header"><h2 id="offers-h" class="card-title">Offers for your cards</h2><a href="{{ route('app.offers.index', ['mine' => 1]) }}" class="text-sm">All</a></div>
            @if($offers->isEmpty())
                <div class="card-pad text-sm text-muted">No verified offers for your cards right now.</div>
            @else
                <ul class="divide-y divide-line">@foreach($offers as $o)<li class="px-5 py-3"><a href="{{ route('app.offers.show', $o) }}" class="text-sm font-medium text-ink-900">{{ $o->title }}</a><p class="text-xs text-muted">{{ $o->merchant?->name }} · ends {{ $o->ends_at?->format('j M') ?? '—' }}</p></li>@endforeach</ul>
            @endif
        </section>
    </div>
</x-layouts.app>
