<x-layouts.auth title="Verify your email">
    <span class="feature-icon"><x-icon name="mail" /></span>
    <h1 class="mt-4 text-xl font-semibold">Check your inbox</h1>
    <p class="mt-2 text-sm text-muted">We sent a verification link to <strong class="text-ink-900">{{ auth()->user()->email }}</strong>. Open it to finish setting up your account. The link expires in 60 minutes.</p>
    <form method="POST" action="{{ route('verification.send') }}" class="mt-6">
        @csrf
        <button type="submit" class="btn btn-primary w-full">Resend verification email</button>
    </form>
    <form method="POST" action="{{ route('logout') }}" class="mt-3">
        @csrf
        <button type="submit" class="btn btn-ghost w-full">Sign out</button>
    </form>
</x-layouts.auth>
