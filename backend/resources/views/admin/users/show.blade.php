<x-layouts.admin :title="$user->name">
    <x-ui.page-header :title="$user->name" :subtitle="$user->email" />
    <x-ui.alert type="info" class="mb-5">Card holdings, balances and comparisons are private to the user and not shown here. This view is logged.</x-ui.alert>
    <div class="grid gap-6 lg:grid-cols-3">
        <section class="card card-pad space-y-2 text-sm">
            <p><span class="text-muted">Status:</span> <strong>{{ str_replace('_', ' ', $user->status) }}</strong></p>
            <p><span class="text-muted">Email verified:</span> {{ $user->email_verified_at?->format('j M Y') ?? 'No' }}</p>
            <p><span class="text-muted">Two-step verification:</span> {{ $user->hasMfaEnabled() ? 'On' : 'Off' }}</p>
            <p><span class="text-muted">Last sign-in:</span> {{ $user->last_login_at?->diffForHumans() ?? 'never' }}</p>
            <p><span class="text-muted">Plan:</span> {{ $subscription?->plan->name ?? 'Free' }} @if($subscription)({{ $subscription->status }})@endif</p>
            <p><span class="text-muted">Counts:</span> {{ $user->cards_count }} cards · {{ $user->loyalty_accounts_count }} balances · {{ $user->travel_goals_count }} goals · {{ $user->comparisons_count }} comparisons</p>
            @if($deletion)<p class="text-red-800">Deletion scheduled for {{ $deletion->scheduled_for->format('j M Y') }}</p>@endif
        </section>
        <section class="card lg:col-span-2"><div class="card-header"><h2 class="card-title">Support tickets</h2></div>
            <ul class="divide-y divide-line">@forelse($tickets as $t)<li class="flex justify-between px-6 py-2.5 text-sm"><a href="{{ route('admin.support.show', $t) }}">{{ $t->reference }} · {{ $t->subject }}</a><span>{{ $t->status }}</span></li>@empty<li class="px-6 py-3 text-sm text-muted">None.</li>@endforelse</ul>
        </section>
    </div>
    @if($canManage)
        <section class="card card-pad mt-6 max-w-xl">
            @if($user->status === 'suspended')
                <form method="POST" action="{{ route('admin.users.unsuspend', $user) }}">@csrf<button class="btn btn-secondary">Reinstate account</button></form>
            @else
                <form method="POST" action="{{ route('admin.users.suspend', $user) }}" class="space-y-3" data-confirm="Suspend this account and sign it out everywhere?" data-confirm-label="Suspend">@csrf
                    <x-ui.field name="reason" label="Reason (logged)" required maxlength="500" />
                    <button class="btn btn-danger-outline">Suspend account</button>
                </form>
            @endif
        </section>
    @endif
</x-layouts.admin>
