<x-layouts.auth title="Two-step verification">
    <h1 class="text-xl font-semibold">Two-step verification</h1>
    <p class="mt-1 text-sm text-muted">Enter the 6-digit code from your authenticator app.</p>
    <form method="POST" action="{{ route('two-factor.verify') }}" class="mt-6 space-y-5">
        @csrf
        <x-ui.field name="code" label="Authentication code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]*" maxlength="7" autofocus />
        <button type="submit" class="btn btn-primary w-full">Verify</button>
    </form>
    <details class="mt-6 text-sm">
        <summary class="cursor-pointer font-medium text-brand-700">Use a recovery code instead</summary>
        <form method="POST" action="{{ route('two-factor.verify') }}" class="mt-4 space-y-4">
            @csrf
            <x-ui.field name="recovery_code" label="Recovery code" autocomplete="off" />
            <button type="submit" class="btn btn-secondary w-full">Use recovery code</button>
        </form>
    </details>
</x-layouts.auth>
