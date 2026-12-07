<x-layouts.admin title="Feature flags">
    <x-ui.page-header title="Feature flags" subtitle="Changes require re-authentication and are logged." />
    <div class="card divide-y divide-line">
        @forelse($flags as $f)
            <form method="POST" action="{{ route('admin.flags.update', $f) }}" class="flex flex-wrap items-center justify-between gap-3 px-6 py-4">@csrf @method('PUT')
                <div><p class="font-mono text-sm font-medium">{{ $f->key }}</p><p class="text-sm text-muted">{{ $f->description }}</p></div>
                <div class="flex items-center gap-3"><span class="badge {{ $f->enabled ? 'badge-verified' : 'badge-neutral' }}">{{ $f->enabled ? 'On' : 'Off' }}</span><input type="hidden" name="enabled" value="{{ $f->enabled ? 0 : 1 }}"><button class="btn btn-secondary btn-sm">Turn {{ $f->enabled ? 'off' : 'on' }}</button></div>
            </form>
        @empty
            <p class="px-6 py-6 text-sm text-muted">No flags defined. Seed them with <code>php artisan db:seed --class=PlatformSeeder</code>.</p>
        @endforelse
    </div>
</x-layouts.admin>
