<x-layouts.auth title="Create account">
    <h1 class="text-xl font-semibold">Create your TrivCash account</h1>
    <p class="mt-1 text-sm text-muted">Already have one? <a href="{{ route('login') }}">Sign in</a></p>
    <form method="POST" action="{{ route('register.store') }}" class="mt-6 space-y-5" novalidate>
        @csrf
        <x-ui.field name="name" label="Your name" autocomplete="name" required autofocus />
        <x-ui.field name="email" label="Email address" type="email" autocomplete="email" required />
        <x-ui.field name="password" label="Password" type="password" autocomplete="new-password" required hint="At least 10 characters with upper and lower case letters and a number." />
        <x-ui.field name="password_confirmation" label="Confirm password" type="password" autocomplete="new-password" required />
        <div class="space-y-3 rounded-lg bg-canvas p-4">
            <x-ui.checkbox name="accept_terms" label="I agree to the Terms and Conditions and Privacy Policy" :checked="old('accept_terms')" required>
            </x-ui.checkbox>
            <p class="pl-7 text-[13px] text-muted">Read the <a href="{{ route('terms') }}" target="_blank" rel="noopener">Terms</a> and <a href="{{ route('privacy') }}" target="_blank" rel="noopener">Privacy Policy</a>.</p>
            <x-ui.checkbox name="marketing_email" label="Email me occasional product updates (optional)" :checked="old('marketing_email')" />
        </div>
        <button type="submit" class="btn btn-primary w-full" data-busy-text="Creating account…">Create account</button>
    </form>
    <p class="mt-5 text-xs text-muted">We will email you a link to verify your address. TrivCash does not need your card number to work.</p>
</x-layouts.auth>
