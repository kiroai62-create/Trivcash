<x-layouts.admin title="Audit log">
    <x-ui.page-header title="Audit log" subtitle="Security and administrative actions. Secrets, tokens and card data are never recorded." />
    <form method="GET" class="mb-4 flex flex-wrap gap-2">
        <input name="action" value="{{ $filters['action'] ?? '' }}" class="input max-w-xs" placeholder="Action prefix, e.g. rule." aria-label="Action">
        <select name="actor_type" class="input max-w-[10rem]" aria-label="Actor type"><option value="">Any actor</option>@foreach(['admin', 'user', 'system'] as $t)<option value="{{ $t }}" @selected(($filters['actor_type'] ?? '') === $t)>{{ ucfirst($t) }}</option>@endforeach</select>
        <input name="actor_id" value="{{ $filters['actor_id'] ?? '' }}" class="input max-w-[8rem]" placeholder="Actor ID" inputmode="numeric" aria-label="Actor ID">
        <button class="btn btn-secondary">Filter</button>
    </form>
    <div class="card table-wrap"><table class="table table-compact">
        <thead><tr><th>When</th><th>Actor</th><th>Action</th><th>Subject</th><th>Details</th><th>IP</th></tr></thead>
        <tbody>@forelse($logs as $l)<tr><td class="whitespace-nowrap">{{ $l->created_at->format('j M Y H:i:s') }}</td><td>{{ $l->actor_type }}#{{ $l->actor_id }}</td><td class="font-mono text-xs">{{ $l->action }}</td><td>{{ $l->subject_type }}@if($l->subject_id)#{{ $l->subject_id }}@endif</td><td class="max-w-md text-xs break-anywhere">{{ $l->metadata ? json_encode($l->metadata, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : '' }}</td><td class="text-xs">{{ $l->ip_address }}</td></tr>@empty<tr><td colspan="6" class="text-muted">No entries.</td></tr>@endforelse</tbody>
    </table></div>
    <div class="mt-4">{{ $logs->links() }}</div>
</x-layouts.admin>
