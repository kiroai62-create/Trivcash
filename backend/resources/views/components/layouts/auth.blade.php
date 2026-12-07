@props(['title' => null])
<x-layouts.base :title="$title" :noindex="true" body-class="bg-canvas">
    @include('partials.flash')
    <main id="main" tabindex="-1" class="flex min-h-screen flex-col items-center justify-center px-4 py-12">
        <a href="{{ route('home') }}" class="mb-8 no-underline hover:no-underline" aria-label="TrivCash home"><x-logo class="h-9" /></a>
        <div class="card card-pad w-full max-w-md sm:p-8">{{ $slot }}</div>
        <p class="mt-6 max-w-md text-center text-xs text-muted"><x-icon name="shield" class="mr-1 inline size-3.5 align-[-2px]" />TrivCash never asks for your card number, CVV, OTP, PIN or banking password.</p>
    </main>
</x-layouts.base>
