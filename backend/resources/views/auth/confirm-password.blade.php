<x-layouts.auth title="Confirm password">
    <h1 class="text-xl font-semibold">Confirm your password</h1>
    <p class="mt-1 text-sm text-muted">For your security, please confirm your password to continue.</p>
    <form method="POST" action="{{ url('/confirm-password') }}" class="mt-6 space-y-5">
        @csrf
        <x-ui.field name="password" label="Password" type="password" autocomplete="current-password" required autofocus />
        <button type="submit" class="btn btn-primary w-full">Confirm</button>
    </form>
</x-layouts.auth>
