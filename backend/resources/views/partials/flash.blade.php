<div class="pointer-events-none fixed inset-x-0 top-3 z-50 flex flex-col items-center gap-2 px-4 sm:items-end sm:px-6" aria-live="polite">
    @foreach(['success' => 'check-circle', 'status' => 'info', 'warning' => 'alert', 'error' => 'x-circle'] as $key => $icon)
        @if(session($key))
            <div class="toast {{ $key === 'error' ? 'border-red-200' : ($key === 'warning' ? 'border-amber-300' : 'border-line') }}" data-toast role="{{ $key === 'error' ? 'alert' : 'status' }}">
                <x-icon :name="$icon" class="mt-0.5 size-5 shrink-0 {{ $key === 'success' ? 'text-emerald-700' : ($key === 'error' ? 'text-red-700' : ($key === 'warning' ? 'text-amber-700' : 'text-sky-700')) }}" />
                <p class="flex-1 text-ink-900">{{ session($key) }}</p>
                <button type="button" class="btn btn-ghost btn-icon -my-1 -mr-2" data-toast-close aria-label="Dismiss"><x-icon name="x" class="size-4" /></button>
            </div>
        @endif
    @endforeach
</div>
