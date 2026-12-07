<x-layouts.app title="Profile">
    <x-ui.page-header title="Settings" />
    @include('app.settings._tabs')
    <form method="POST" action="{{ route('app.settings.profile.update') }}" class="card card-pad max-w-2xl space-y-5">
        @csrf @method('PUT')
        <x-ui.field name="name" label="Name" :value="$user->name" required maxlength="120" autocomplete="name" />
        <div class="field"><span class="label">Email</span><p class="text-[15px]">{{ $user->email }} @if($user->hasVerifiedEmail())<x-ui.badge type="verified">Verified</x-ui.badge>@endif</p><p class="hint">To change your email, contact support from this account.</p></div>
        <x-ui.field name="city" label="City (optional)" :value="$user->profile?->city" maxlength="80" />
        <button class="btn btn-primary">Save profile</button>
    </form>
</x-layouts.app>
