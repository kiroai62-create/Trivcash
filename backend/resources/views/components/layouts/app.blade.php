@props(['title' => null])
@php
$user = auth()->user();
$sections = [
    null => [
        ['app.dashboard', 'Dashboard', 'home'],
    ],
    'Wallet' => [
        ['app.cards.index', 'My cards', 'card'],
        ['app.rewards.index', 'Points & miles', 'wallet'],
    ],
    'Decide' => [
        ['app.compare.index', 'Best card for a purchase', 'scale'],
        ['app.offers.index', 'Offers & gift cards', 'tag'],
        ['app.travel.index', 'Travel planner', 'plane'],
        ['app.goals.index', 'Travel goals', 'target'],
        ['app.assistant.index', 'Rewards assistant', 'sparkles'],
    ],
    'Account' => [
        ['app.support.index', 'Support', 'lifebuoy'],
        ['app.billing', 'Plan & billing', 'file'],
        ['app.settings.profile', 'Settings', 'settings'],
    ],
];
$unread = $user->unreadNotifications()->count();
$pendingDeletion = $user->status === \App\Models\User::STATUS_PENDING_DELETION;
@endphp
<x-layouts.base :title="$title" :noindex="true">
    <div class="min-h-screen lg:grid lg:grid-cols-[17rem_minmax(0,1fr)]">
        <aside id="app-sidebar" class="fixed inset-y-0 left-0 z-40 hidden w-72 overflow-y-auto border-r border-line bg-white lg:static lg:block lg:w-auto" aria-label="App navigation" data-dismissible="true">
            <div class="flex h-16 items-center justify-between border-b border-line px-5">
                <a href="{{ route('app.dashboard') }}" class="no-underline hover:no-underline" aria-label="TrivCash dashboard"><x-logo /></a>
                <button type="button" class="btn btn-ghost btn-icon lg:hidden" data-toggle="app-sidebar" aria-expanded="true" aria-label="Close menu"><x-icon name="x" /></button>
            </div>
            <nav class="px-3 py-3">
                @foreach($sections as $heading => $links)
                    @if($heading)<p class="nav-section">{{ $heading }}</p>@endif
                    <ul class="space-y-0.5">
                        @foreach($links as [$route, $label, $icon])
                            @php $base = \Illuminate\Support\Str::beforeLast($route, '.'); $active = request()->routeIs($route) || (str_ends_with($route, '.index') && request()->routeIs($base.'.*')) || ($route === 'app.settings.profile' && request()->routeIs('app.settings.*')); @endphp
                            <li><a href="{{ route($route) }}" class="nav-link" @if($active) aria-current="page" @endif><x-icon :name="$icon" />{{ $label }}</a></li>
                        @endforeach
                    </ul>
                @endforeach
            </nav>
        </aside>
        <div class="flex min-w-0 flex-col">
            <header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-3 border-b border-line bg-white/90 px-4 backdrop-blur sm:px-6">
                <div class="flex items-center gap-2">
                    <button type="button" class="btn btn-ghost btn-icon lg:hidden" data-toggle="app-sidebar" aria-expanded="false" aria-controls="app-sidebar" aria-label="Open menu"><x-icon name="menu" /></button>
                    <a href="{{ route('app.dashboard') }}" class="lg:hidden no-underline hover:no-underline" aria-label="Dashboard"><x-logo class="h-7" /></a>
                </div>
                <div class="flex items-center gap-1 sm:gap-2">
                    <a href="{{ route('app.notifications.index') }}" class="btn btn-ghost btn-icon relative" aria-label="Notifications{{ $unread ? ', '.$unread.' unread' : '' }}">
                        <x-icon name="bell" />
                        @if($unread)<span class="absolute -top-0.5 -right-0.5 min-w-5 rounded-full bg-red-700 px-1 text-center text-[11px] font-semibold leading-5 text-white" aria-hidden="true">{{ $unread > 9 ? '9+' : $unread }}</span>@endif
                    </a>
                    <span class="hidden max-w-48 truncate text-sm font-medium text-ink-700 sm:inline" title="{{ $user->email }}">{{ $user->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-ghost btn-sm"><x-icon name="logout" class="size-4" /><span class="hidden sm:inline">Sign out</span></button>
                    </form>
                </div>
            </header>
            @include('partials.announcements')
            @if($pendingDeletion)
                <div class="border-b border-red-200 bg-red-50 px-4 py-2.5 text-sm text-red-950 sm:px-6">
                    <x-icon name="alert" class="mr-1 inline size-4 align-[-3px]" />Your account is scheduled for deletion. <a href="{{ route('app.settings.privacy') }}" class="font-semibold text-red-900">Review or cancel</a>
                </div>
            @endif
            @include('partials.flash')
            <main id="main" tabindex="-1" class="flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <div class="mx-auto w-full max-w-6xl">{{ $slot }}</div>
            </main>
            <footer class="border-t border-line px-4 py-4 text-xs text-muted sm:px-6">
                Estimates are based on card terms on record and may be out of date. <a href="{{ route('disclaimer') }}">Disclaimer</a> · <a href="{{ route('privacy') }}">Privacy</a>
            </footer>
        </div>
    </div>
</x-layouts.base>
