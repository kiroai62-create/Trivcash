<x-layouts.app :title="$ticket->subject">
    <x-ui.page-header :eyebrow="$ticket->reference.' · '.ucfirst($ticket->category)" :title="$ticket->subject" :subtitle="$ticket->escalated ? config('trivcash.support.payment_response_time_text') : config('trivcash.support.response_time_text')" />
    <ol class="space-y-4">
        @foreach($ticket->publicMessages as $m)
            <li class="card card-pad {{ $m->author_type === 'admin' ? 'border-brand-200 bg-brand-50/40' : '' }}">
                <p class="text-xs font-medium text-muted">{{ $m->author_type === 'admin' ? 'TrivCash support' : 'You' }} · {{ $m->created_at->timezone('Asia/Kolkata')->format('j M Y, H:i') }} IST</p>
                <p class="mt-2 whitespace-pre-line text-[15px] break-anywhere">{{ $m->body }}</p>
            </li>
        @endforeach
    </ol>
    @if($ticket->status !== 'closed')
        <form method="POST" action="{{ route('app.support.reply', $ticket) }}" class="card card-pad mt-6 space-y-4">
            @csrf
            <x-ui.field name="body" label="Reply" type="textarea" rows="4" required maxlength="5000" />
            <button class="btn btn-primary">Send reply</button>
        </form>
    @else
        <x-ui.alert type="neutral" class="mt-6">This ticket is closed. <a href="{{ route('app.support.create') }}">Open a new ticket</a> if you need more help.</x-ui.alert>
    @endif
</x-layouts.app>
