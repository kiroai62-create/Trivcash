<x-layouts.app title="Notification settings">
    <x-ui.page-header title="Settings" />
    @include('app.settings._tabs')
    <form method="POST" action="{{ route('app.settings.notifications.update') }}" class="card card-pad max-w-2xl space-y-5">
        @csrf @method('PUT')
        <fieldset class="space-y-4"><legend class="legend -ml-1">Email me about</legend>
            @foreach($keys as $key => $label)<x-ui.checkbox :name="$key" :label="$label" :checked="$prefs[$key] ?? ($key !== 'marketing_email')" />@endforeach
        </fieldset>
        <fieldset class="space-y-4"><legend class="legend -ml-1">In the app</legend>
            <x-ui.checkbox name="reminders_in_app" label="Show reminders in my notifications" :checked="$prefs['reminders'] ?? true" />
        </fieldset>
        <p class="hint">Security emails, such as password resets and sign-in alerts, are always sent.</p>
        <button class="btn btn-primary">Save preferences</button>
    </form>
</x-layouts.app>
