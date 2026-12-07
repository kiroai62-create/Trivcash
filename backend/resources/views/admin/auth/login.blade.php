<x-layouts.auth title="Admin sign in">
    <p class="eyebrow">Administration</p>
    <h1 class="mt-1 text-xl font-semibold">Sign in to the admin panel</h1>
    <form method="POST" action="{{ route('admin.login.store') }}" class="mt-6 space-y-5">
        @csrf
        <x-ui.field name="email" label="Email" type="email" autocomplete="username" required autofocus />
        <x-ui.field name="password" label="Password" type="password" autocomplete="current-password" required />
        <button class="btn btn-dark w-full">Continue</button>
    </form>
    <p class="mt-4 text-xs text-muted">Two-step verification is required for every admin account. Access is logged.</p>
</x-layouts.auth>
