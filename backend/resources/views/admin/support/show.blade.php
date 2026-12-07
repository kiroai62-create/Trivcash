<x-layouts.admin :title="$ticket->reference">
    <x-ui.page-header :eyebrow="$ticket->reference.' · '.$ticket->category" :title="$ticket->subject" :subtitle="$ticket->user?->email" />
    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_18rem]">
        <div class="space-y-4">
            @foreach($ticket->messages as $m)
                <article class="card card-pad {{ $m->is_internal ? 'border-amber-300 bg-amber-50' : ($m->author_type === 'admin' ? 'border-brand-200' : '') }}">
                    <p class="text-xs text-muted">{{ $m->author_type === 'admin' ? ($m->admin?->name ?? 'Admin') : 'User' }} · {{ $m->created_at->format('j M Y H:i') }} @if($m->is_internal)<x-ui.badge type="warning">Internal note</x-ui.badge>@endif</p>
                    <p class="mt-2 whitespace-pre-line text-sm break-anywhere">{{ $m->body }}</p>
                </article>
            @endforeach
            <form method="POST" action="{{ route('admin.support.reply', $ticket) }}" class="card card-pad space-y-3">@csrf
                <x-ui.field name="body" label="Reply" type="textarea" rows="5" required />
                <div class="flex flex-wrap items-center gap-4">
                    <x-ui.checkbox name="internal" label="Internal note (not sent to user)" />
                    <select name="status" class="input max-w-xs" aria-label="Set status"><option value="">Status: awaiting user</option>@foreach(\App\Models\SupportTicket::STATUSES as $s)<option value="{{ $s }}">{{ str_replace('_', ' ', $s) }}</option>@endforeach</select>
                    <button class="btn btn-primary">Send</button>
                </div>
                <p class="hint">Never ask users for card numbers, CVV, OTP, PIN or passwords.</p>
            </form>
        </div>
        <form method="POST" action="{{ route('admin.support.update', $ticket) }}" class="card card-pad h-fit space-y-4">@csrf @method('PUT')
            <x-ui.field name="status" label="Status" type="select">@foreach(\App\Models\SupportTicket::STATUSES as $s)<option value="{{ $s }}" @selected($ticket->status === $s)>{{ str_replace('_', ' ', $s) }}</option>@endforeach</x-ui.field>
            <x-ui.field name="priority" label="Priority" type="select">@foreach(\App\Models\SupportTicket::PRIORITIES as $p)<option value="{{ $p }}" @selected($ticket->priority === $p)>{{ $p }}</option>@endforeach</x-ui.field>
            <x-ui.field name="assigned_admin_id" label="Assigned to" type="select"><option value="">Unassigned</option>@foreach($admins as $a)<option value="{{ $a->id }}" @selected($ticket->assigned_admin_id === $a->id)>{{ $a->name }}</option>@endforeach</x-ui.field>
            <x-ui.checkbox name="escalated" label="Escalated" :checked="$ticket->escalated" />
            <button class="btn btn-secondary w-full">Update ticket</button>
        </form>
    </div>
</x-layouts.admin>
