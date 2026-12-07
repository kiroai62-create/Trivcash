<x-layouts.app title="Support">
    <x-ui.page-header title="Support" :subtitle="config('trivcash.support.response_time_text')">
        <x-slot:actions><a href="{{ route('app.support.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" />New ticket</a></x-slot:actions>
    </x-ui.page-header>
    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <section class="card">
            <div class="card-header"><h2 class="card-title">Your tickets</h2></div>
            @if($tickets->isEmpty())
                <div class="card-pad text-sm text-muted">No tickets yet.</div>
            @else
                <ul class="divide-y divide-line">@foreach($tickets as $t)
                    <li class="flex flex-wrap items-center justify-between gap-2 px-6 py-3">
                        <div class="min-w-0"><a href="{{ route('app.support.show', $t) }}" class="font-medium text-ink-900 break-anywhere">{{ $t->subject }}</a><p class="text-xs text-muted">{{ $t->reference }} · {{ ucfirst($t->category) }} · updated {{ $t->last_activity_at?->diffForHumans() }}</p></div>
                        <span class="badge {{ in_array($t->status, ['resolved', 'closed']) ? 'badge-neutral' : ($t->status === 'awaiting_user' ? 'badge-stale' : 'badge-brand') }}">{{ $t->status === 'awaiting_user' ? 'Waiting for you' : ($t->status === 'awaiting_support' || $t->status === 'open' ? 'With our team' : ucfirst($t->status)) }}</span>
                    </li>
                @endforeach</ul>
                <div class="px-6 py-3">{{ $tickets->links() }}</div>
            @endif
        </section>
        <aside class="space-y-4">
            <div class="card card-pad"><h2 class="font-semibold">Help centre</h2><ul class="mt-2 space-y-2 text-sm">@forelse($faqs as $f)<li><a href="{{ route('faq') }}">{{ $f->question }}</a></li>@empty<li class="text-muted">No articles yet.</li>@endforelse</ul></div>
            <x-ui.alert type="warning">Never share your card number, CVV, OTP or passwords in a ticket.</x-ui.alert>
        </aside>
    </div>
</x-layouts.app>
