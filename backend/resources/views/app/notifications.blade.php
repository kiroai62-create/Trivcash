<x-layouts.app title="Notifications">
    <x-ui.page-header title="Notifications"><x-slot:actions><form method="POST" action="{{ route('app.notifications.read-all') }}">@csrf<button class="btn btn-secondary btn-sm">Mark all as read</button></form></x-slot:actions></x-ui.page-header>
    @if($notifications->isEmpty())
        <x-ui.empty icon="bell" title="No notifications">Reminders, support replies and account updates appear here.</x-ui.empty>
    @else
        <ul class="card divide-y divide-line">@foreach($notifications as $n)
            <li class="flex gap-3 px-6 py-4">
                <x-icon name="bell" class="mt-0.5 size-5 shrink-0 {{ $n->read_at ? 'text-muted' : 'text-brand-600' }}" />
                <div class="min-w-0 flex-1"><p class="font-medium">{{ $n->data['title'] ?? 'Notification' }} @unless($n->read_at)<span class="badge badge-brand ml-1">New</span>@endunless</p><p class="text-sm text-muted break-anywhere">{{ $n->data['body'] ?? '' }}</p><p class="mt-1 text-xs text-muted">{{ $n->created_at->diffForHumans() }}</p></div>
                @if(! empty($n->data['url']) && str_starts_with($n->data['url'], config('app.url')))<a href="{{ $n->data['url'] }}" class="text-sm">Open</a>@endif
            </li>
        @endforeach</ul>
        <div class="mt-4">{{ $notifications->links() }}</div>
    @endif
</x-layouts.app>
