<x-layouts.auth title="Admin verification">
    <h1 class="text-xl font-semibold">Enter your verification code</h1>
    <form method="POST" action="{{ route('admin.mfa.verify') }}" class="mt-6 space-y-4">@csrf
        <x-ui.field name="code" label="6-digit code" inputmode="numeric" autocomplete="one-time-code" autofocus />
        <button class="btn btn-dark w-full">Verify</button>
    </form>
    <details class="mt-5 text-sm"><summary class="cursor-pointer font-medium">Use a recovery code</summary>
        <form method="POST" action="{{ route('admin.mfa.verify') }}" class="mt-3 space-y-3">@csrf<x-ui.field name="recovery_code" label="Recovery code" /><button class="btn btn-secondary w-full">Use code</button></form>
    </details>
    <form method="POST" action="{{ route('admin.logout') }}" class="mt-4">@csrf<button class="btn btn-ghost w-full">Sign out</button></form>
</x-layouts.auth>
