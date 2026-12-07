<x-layouts.admin title="Background jobs">
    <x-ui.page-header title="Background jobs" />
    <div class="grid gap-6 lg:grid-cols-2">
        <section class="card"><div class="card-header"><h2 class="card-title">Scheduled tasks</h2></div>
            <div class="table-wrap"><table class="table table-compact"><thead><tr><th>Task</th><th>Last run</th><th>Status</th><th>Message</th></tr></thead><tbody>
            @forelse($heartbeats as $h)<tr><td class="font-mono text-xs">{{ $h->name }}</td><td>{{ $h->last_ran_at?->diffForHumans() }}</td><td><span class="badge {{ $h->last_status === 'ok' ? 'badge-verified' : 'badge-danger' }}">{{ $h->last_status }}</span></td><td class="text-xs break-anywhere">{{ $h->last_message }}</td></tr>@empty<tr><td colspan="4" class="text-muted">The scheduler has not run yet.</td></tr>@endforelse
            </tbody></table></div>
        </section>
        <section class="card"><div class="card-header"><h2 class="card-title">Queues</h2></div>
            <div class="table-wrap"><table class="table table-compact"><thead><tr><th>Queue</th><th class="text-right">Pending</th><th>Oldest</th></tr></thead><tbody>
            @forelse($pending as $p)<tr><td>{{ $p->queue }}</td><td class="text-right">{{ $p->total }}</td><td>{{ \Illuminate\Support\Carbon::createFromTimestamp($p->oldest)->diffForHumans() }}</td></tr>@empty<tr><td colspan="3" class="text-muted">No pending jobs.</td></tr>@endforelse
            </tbody></table></div>
        </section>
    </div>
    <section class="card mt-6"><div class="card-header"><h2 class="card-title">Failed jobs</h2></div>
        <div class="table-wrap"><table class="table table-compact"><thead><tr><th>Failed</th><th>Queue</th><th>Error</th><th></th></tr></thead><tbody>
        @forelse($failed as $f)<tr><td>{{ $f['failed_at'] }}</td><td>{{ $f['queue'] }}</td><td class="text-xs break-anywhere">{{ $f['error'] }}</td><td>@if(auth('admin')->user()->hasPermission('jobs.manage'))<form method="POST" action="{{ route('admin.jobs.retry', $f['uuid']) }}">@csrf<button class="btn btn-ghost btn-sm">Retry</button></form>@endif</td></tr>@empty<tr><td colspan="4" class="text-muted">No failed jobs.</td></tr>@endforelse
        </tbody></table></div>
    </section>
    <section class="card mt-6"><div class="card-header"><h2 class="card-title">Recent webhook events</h2></div>
        <div class="table-wrap"><table class="table table-compact"><thead><tr><th>Received</th><th>Provider</th><th>Type</th><th>Status</th><th class="text-right">Attempts</th><th>Error</th></tr></thead><tbody>
        @forelse($webhooks as $w)<tr><td>{{ $w->created_at->format('j M H:i') }}</td><td>{{ $w->provider }}</td><td class="font-mono text-xs">{{ $w->event_type }}</td><td>{{ $w->status }}</td><td class="text-right">{{ $w->attempts }}</td><td class="text-xs">{{ $w->error }}</td></tr>@empty<tr><td colspan="6" class="text-muted">None.</td></tr>@endforelse
        </tbody></table></div>
    </section>
</x-layouts.admin>
