<x-layouts.auth title="Recovery codes">
    <h1 class="text-xl font-semibold">Save your recovery codes</h1>
    <p class="mt-1 text-sm text-muted">Store these in your password manager. Each works once. They will not be shown again.</p>
    <pre id="codes" class="mt-4 rounded-lg bg-canvas p-4 font-mono text-sm">{{ implode("\n", $codes) }}</pre>
    <button type="button" class="btn btn-secondary mt-3 w-full" data-copy="#codes">Copy codes</button>
    <a href="{{ route('admin.dashboard') }}" class="btn btn-dark mt-3 w-full">I have saved them</a>
</x-layouts.auth>
