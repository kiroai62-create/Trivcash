<x-layouts.auth title="Temporarily unavailable">
    <span class="feature-icon"><x-icon name="eye-off" /></span>
    <h1 class="mt-4 text-xl font-semibold">This feature is not available</h1>
    <p class="mt-2 text-sm text-muted">{{ $message ?: 'This feature depends on a service that is not connected yet.' }}</p>
    <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('home') }}" class="btn btn-secondary mt-6 w-full">Go back</a>
</x-layouts.auth>
