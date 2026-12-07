<nav class="mb-6 flex gap-6 overflow-x-auto border-b border-line" aria-label="Settings sections">
    @foreach(['app.settings.profile' => 'Profile', 'app.settings.security' => 'Security', 'app.settings.notifications' => 'Notifications', 'app.settings.privacy' => 'Privacy & data'] as $route => $label)
        <a href="{{ route($route) }}" class="tab shrink-0" @if(request()->routeIs($route)) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
