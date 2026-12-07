<x-layouts.app title="Travel goals">
    <x-ui.page-header title="Travel goals" subtitle="Track progress towards a redemption. Progress uses your entered balances and current transfer ratios.">
        <x-slot:actions><a href="{{ route('app.goals.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" />New goal</a></x-slot:actions>
    </x-ui.page-header>
    @if($goals->isEmpty())
        <x-ui.empty icon="target" title="No goals yet" :action="route('app.goals.create')" action-label="Create a goal">For example: "Return flight to Singapore in business, about 60,000 miles."</x-ui.empty>
    @else
        <ul class="grid gap-4 md:grid-cols-2">
            @foreach($goals as $g)
                <li class="card card-pad">
                    <div class="flex items-start justify-between gap-3"><div class="min-w-0"><h2 class="font-semibold break-anywhere"><a href="{{ route('app.goals.show', $g['goal']) }}" class="text-ink-900">{{ $g['goal']->title }}</a></h2><p class="text-sm text-muted">{{ $g['goal']->destination ?: 'Destination not set' }}@if($g['goal']->target_date) · {{ $g['goal']->target_date->format('M Y') }}@endif</p></div>@if($g['goal']->status !== 'active')<span class="badge badge-neutral">{{ ucfirst($g['goal']->status) }}</span>@endif</div>
                    <div class="mt-4">@include('partials.goal-progress', ['progress' => $g['progress']])</div>
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts.app>
