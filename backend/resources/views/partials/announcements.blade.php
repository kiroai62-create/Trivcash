@php $announcements = \Illuminate\Support\Facades\Cache::remember('announcements.current', 300, fn () => \App\Models\Announcement::current()->latest()->limit(2)->get(['title', 'body', 'level'])->toArray()); @endphp
@foreach($announcements as $a)
    <div class="border-b {{ $a['level'] === 'warning' ? 'border-amber-300 bg-amber-50 text-amber-950' : 'border-sky-200 bg-sky-50 text-sky-950' }}">
        <div class="container-page flex items-start gap-2 py-2.5 text-sm">
            <x-icon :name="$a['level'] === 'warning' ? 'alert' : 'info'" class="mt-0.5 size-4 shrink-0" />
            <p><strong class="font-semibold">{{ $a['title'] }}</strong> {{ $a['body'] }}</p>
        </div>
    </div>
@endforeach
