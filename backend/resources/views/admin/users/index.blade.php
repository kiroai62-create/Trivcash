<x-layouts.admin title="Users">
    <x-ui.page-header title="Users" />
    <form method="GET" class="mb-4 flex max-w-md gap-2" role="search"><input name="q" value="{{ $q }}" class="input" placeholder="Search by email or name" aria-label="Search users"><button class="btn btn-secondary">Search</button></form>
    <div class="card table-wrap"><table class="table">
        <thead><tr><th>Name</th><th>Email</th><th>Status</th><th>Verified</th><th class="text-right">Cards</th><th class="text-right">Tickets</th><th>Joined</th><th></th></tr></thead>
        <tbody>@forelse($users as $u)<tr><td>{{ $u->name }}</td><td class="break-anywhere">{{ $u->email }}</td><td><span class="badge {{ $u->status === 'active' ? 'badge-verified' : 'badge-danger' }}">{{ str_replace('_', ' ', $u->status) }}</span></td><td>{{ $u->email_verified_at ? 'Yes' : 'No' }}</td><td class="text-right">{{ $u->cards_count }}</td><td class="text-right">{{ $u->support_tickets_count }}</td><td>{{ $u->created_at->format('j M Y') }}</td><td><a href="{{ route('admin.users.show', $u) }}" class="btn btn-ghost btn-sm">View</a></td></tr>@empty<tr><td colspan="8" class="py-8 text-center text-muted">No users.</td></tr>@endforelse</tbody>
    </table></div>
    <div class="mt-4">{{ $users->links() }}</div>
</x-layouts.admin>
