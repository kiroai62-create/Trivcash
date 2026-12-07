<x-layouts.admin title="Dashboard">
    <x-ui.page-header title="Admin dashboard" />
    @if($demoData)<x-ui.alert type="warning" title="Demo catalogue data is present" class="mb-5">Records marked "demo" are fictional and for testing only. Remove them before launch (<code>php artisan trivcash:demo --remove</code>).</x-ui.alert>@endif
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">@foreach($stats as $label => $value)<x-ui.stat :label="$label" :value="number_format($value)" />@endforeach</div>
    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="card card-pad"><h2 class="font-semibold">Data freshness</h2>
            <ul class="mt-3 space-y-2 text-sm">
                <li class="flex justify-between"><span>Published rules needing re-verification</span><strong>{{ $stale['rules'] }}</strong></li>
                <li class="flex justify-between"><span>Active offers needing re-verification</span><strong>{{ $stale['offers'] }}</strong></li>
                <li class="flex justify-between"><span>Active transfer rules needing re-verification</span><strong>{{ $stale['transfers'] }}</strong></li>
            </ul>
            <a href="{{ route('admin.freshness') }}" class="btn btn-secondary btn-sm mt-4">Review</a>
        </section>
        <section class="card card-pad"><h2 class="font-semibold">Background processing</h2>
            <ul class="mt-3 space-y-2 text-sm">
                <li class="flex justify-between"><span>Queued jobs</span><strong>{{ $pendingJobs }}</strong></li>
                <li class="flex justify-between"><span>Failed jobs</span><strong class="{{ $failedJobs ? 'text-red-700' : '' }}">{{ $failedJobs }}</strong></li>
                <li class="flex justify-between"><span>Scheduler last ran</span><strong>{{ $heartbeat?->last_ran_at?->diffForHumans() ?? 'never' }}</strong></li>
            </ul>
            @if(! $heartbeat || $heartbeat->last_ran_at?->lt(now()->subMinutes(15)))<x-ui.alert type="warning" class="mt-3">The scheduler does not appear to be running.</x-ui.alert>@endif
        </section>
        <section class="card card-pad"><h2 class="font-semibold">Integrations</h2>
            <ul class="mt-3 space-y-2 text-sm">@foreach($integrations as $status => $count)<li class="flex justify-between"><span>{{ ucfirst(str_replace('_', ' ', $status)) }}</span><strong>{{ $count }}</strong></li>@endforeach</ul>
            <a href="{{ route('admin.integrations.index') }}" class="btn btn-secondary btn-sm mt-4">Details</a>
        </section>
    </div>
</x-layouts.admin>
