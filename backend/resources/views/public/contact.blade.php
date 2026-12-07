<x-layouts.public title="Contact and support" description="Contact the TrivCash team.">
    <div class="container-page grid gap-10 py-16 lg:grid-cols-[1fr_1.2fr]">
        <div>
            <x-ui.page-header eyebrow="Contact" title="Get in touch" subtitle="Questions, data corrections, partnership enquiries or privacy requests." />
            <div class="space-y-4 text-sm">
                <p class="flex gap-2"><x-icon name="clock" class="size-5 shrink-0 text-brand-700" />{{ config('trivcash.support.response_time_text') }}</p>
                <p class="flex gap-2"><x-icon name="mail" class="size-5 shrink-0 text-brand-700" /><a href="mailto:{{ config('trivcash.support.email') }}">{{ config('trivcash.support.email') }}</a></p>
                <p class="flex gap-2"><x-icon name="lifebuoy" class="size-5 shrink-0 text-brand-700" /><span>Have an account? <a href="{{ route('app.support.create') }}">Open a support ticket</a> to track your request.</span></p>
            </div>
            <x-ui.alert type="warning" title="Never share sensitive details" class="mt-6">Do not send your card number, CVV, OTP, PIN or passwords. We will never ask for them. Messages containing them are rejected.</x-ui.alert>
        </div>
        <form method="POST" action="{{ route('contact.store') }}" class="card card-pad space-y-5" novalidate>
            @csrf
            <div class="form-grid">
                <x-ui.field name="name" label="Name" autocomplete="name" required />
                <x-ui.field name="email" label="Email" type="email" autocomplete="email" required />
            </div>
            <x-ui.field name="topic" label="Topic" type="select" required>
                @foreach($topics as $k => $v)<option value="{{ $k }}" @selected(old('topic') === $k)>{{ $v }}</option>@endforeach
            </x-ui.field>
            <x-ui.field name="message" label="Message" type="textarea" rows="6" required maxlength="4000" />
            <div class="hidden" aria-hidden="true"><label for="website">Leave this empty</label><input id="website" name="website" type="text" tabindex="-1" autocomplete="off"></div>
            <button type="submit" class="btn btn-primary">Send message</button>
        </form>
    </div>
</x-layouts.public>
