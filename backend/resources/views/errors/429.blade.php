<x-layouts.auth title="Too many requests">
    <p class="eyebrow">Error 429</p>
    <h1 class="mt-2 text-xl font-semibold">Too many requests</h1>
    <p class="mt-2 text-sm text-muted">Please wait a moment and try again.</p>
    <a href="{{ route('home') }}" class="btn btn-primary mt-6 w-full">Go to the homepage</a>
</x-layouts.auth>
