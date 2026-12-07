<x-layouts.auth title="Sign in">
    <h1 class="text-xl font-semibold">Sign in to TrivCash</h1>
    <p class="mt-1 text-sm text-muted">New here? <a href="{{ route('register') }}">Create a free account</a></p>
    <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-5" novalidate>
        @csrf
        <x-ui.field name="email" label="Email address" type="email" autocomplete="email" required autofocus />
        <x-ui.field name="password" label="Password" type="password" autocomplete="current-password" required />
        <div class="flex items-center justify-between gap-3">
            <x-ui.checkbox name="remember" label="Keep me signed in" />
            <a href="{{ route('password.request') }}" class="text-sm">Forgot password?</a>
        </div>
        <button type="submit" class="btn btn-primary w-full" data-busy-text="Signing in…">Sign in</button>
    </form>
</x-layouts.auth>
