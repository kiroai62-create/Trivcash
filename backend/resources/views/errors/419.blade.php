<x-layouts.auth title="Your session expired">
    <p class="eyebrow">Error 419</p>
    <h1 class="mt-2 text-xl font-semibold">Your session expired</h1>
    <p class="mt-2 text-sm text-muted">Please go back, refresh the page and try again.</p>
    <a href="{{ route('home') }}" class="btn btn-primary mt-6 w-full">Go to the homepage</a>
</x-layouts.auth>
