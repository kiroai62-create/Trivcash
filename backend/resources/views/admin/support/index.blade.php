<x-layouts.admin title="Support tickets">
    <x-ui.page-header title="Support tickets" />
    <nav class="mb-4 flex flex-wrap gap-4 border-b border-line">@foreach(['open' => 'Open', 'awaiting_support' => 'Awaiting support', 'awaiting_user' => 'Awaiting user', 'resolved' => 'Resolved', 'closed' => 'Closed', 'all' => 'All'] as $k => $l)<a href="{{ route('admin.support.index', ['status' => $k]) }}" class="tab" @if($status === $k) aria-current="page" @endif>{{ $l }}</a>@endforeach</nav>
    <div class="card table-wrap"><table class="table">
        <thead><tr><th>Ref</th><th>Subject</th><th>User</th><th>Category</th><th>Priority</th><th>Status</th><th>Assigned</th><th>Last activity</th></tr></thead>
        <tbody>@forelse($tickets as $t)<tr><td class="font-mono text-xs"><a href="{{ route('admin.support.show', $t) }}">{{ $t->reference }}</a></td><td class="break-anywhere">@if($t->escalated)<x-ui.badge type="danger" icon="alert">Escalated</x-ui.badge> @endif{{ $t->subject }}</td><td class="break-anywhere">{{ $t->user?->email }}</td><td>{{ $t->category }}</td><td>{{ $t->priority }}</td><td>{{ str_replace('_', ' ', $t->status) }}</td><td>{{ $t->assignee?->name ?? '—' }}</td><td>{{ $t->last_activity_at?->diffForHumans() }}</td></tr>@empty<tr><td colspan="8" class="py-8 text-center text-muted">No tickets.</td></tr>@endforelse</tbody>
    </table></div>
    <div class="mt-4">{{ $tickets->links() }}</div>
</x-layouts.admin>
