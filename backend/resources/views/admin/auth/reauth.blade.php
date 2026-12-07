<x-layouts.auth title="Confirm identity">
    <h1 class="text-xl font-semibold">Confirm it's you</h1>
    <p class="mt-1 text-sm text-muted">This action is sensitive. Enter your password and a fresh code.</p>
    <form method="POST" action="{{ route('admin.reauth.store') }}" class="mt-6 space-y-4">@csrf
        <x-ui.field name="password" label="Password" type="password" autocomplete="current-password" required autofocus />
        <x-ui.field name="code" label="6-digit code" inputmode="numeric" autocomplete="one-time-code" required />
        <button class="btn btn-dark w-full">Confirm</button>
    </form>
    <a href="{{ route('admin.dashboard') }}" class="btn btn-ghost mt-3 w-full">Cancel</a>
</x-layouts.auth>
