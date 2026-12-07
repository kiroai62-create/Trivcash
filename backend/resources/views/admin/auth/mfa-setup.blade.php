<x-layouts.auth title="Set up two-step verification">
    <h1 class="text-xl font-semibold">Set up two-step verification</h1>
    <p class="mt-1 text-sm text-muted">Admin accounts must use an authenticator app. Scan the code, then enter the 6-digit code.</p>
    <div class="mx-auto mt-5 w-48 rounded-lg border border-line bg-white p-2" role="img" aria-label="QR code">{!! $qr !!}</div>
    <p class="mt-3 text-center text-xs">Key: <code class="break-all font-mono">{{ chunk_split($secret, 4, ' ') }}</code></p>
    <form method="POST" action="{{ route('admin.mfa.setup.confirm') }}" class="mt-5 space-y-4">@csrf
        <x-ui.field name="code" label="6-digit code" inputmode="numeric" autocomplete="one-time-code" required autofocus />
        <button class="btn btn-dark w-full">Confirm</button>
    </form>
</x-layouts.auth>
