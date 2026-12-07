<x-layouts.auth title="Choose a new password">
    <h1 class="text-xl font-semibold">Choose a new password</h1>
    <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-ui.field name="email" label="Email address" type="email" :value="$email" autocomplete="email" required />
        <x-ui.field name="password" label="New password" type="password" autocomplete="new-password" required hint="At least 10 characters with upper and lower case letters and a number." />
        <x-ui.field name="password_confirmation" label="Confirm new password" type="password" autocomplete="new-password" required />
        <button type="submit" class="btn btn-primary w-full">Reset password</button>
    </form>
    <p class="mt-4 text-xs text-muted">Resetting your password signs you out on all devices.</p>
</x-layouts.auth>
