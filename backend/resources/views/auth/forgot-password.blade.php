<x-layouts.auth title="Reset password">
    <h1 class="text-xl font-semibold">Reset your password</h1>
    <p class="mt-1 text-sm text-muted">Enter your account email and we will send a reset link.</p>
    @if(session('status'))<x-ui.alert type="success" class="mt-5">{{ session('status') }}</x-ui.alert>@endif
    <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-5">
        @csrf
        <x-ui.field name="email" label="Email address" type="email" autocomplete="email" required autofocus />
        <button type="submit" class="btn btn-primary w-full">Send reset link</button>
    </form>
    <p class="mt-5 text-center text-sm"><a href="{{ route('login') }}">Back to sign in</a></p>
</x-layouts.auth>
