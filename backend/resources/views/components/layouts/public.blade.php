@props(['title' => null, 'description' => null, 'canonical' => null])
@php
$nav = [
    ['features', 'Features'], ['how-it-works', 'How it works'], ['cards.index', 'Cards'],
    ['calculator', 'Calculator'], ['travel-rewards', 'Travel rewards'], ['pricing', 'Pricing'],
];
@endphp
<x-layouts.base :title="$title" :description="$description" :canonical="$canonical">
    @include('partials.announcements')
    <header class="sticky top-0 z-40 border-b border-line bg-white/90 backdrop-blur supports-[backdrop-filter]:bg-white/75">
        <div class="container-page flex h-16 items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="no-underline hover:no-underline" aria-label="TrivCash home"><x-logo /></a>
            <nav aria-label="Main" class="hidden lg:block">
                <ul class="flex items-center gap-1">
                    @foreach($nav as [$route, $label])
                        <li><a href="{{ route($route) }}" class="rounded-md px-3 py-2 text-sm font-medium text-ink-700 no-underline hover:bg-ink-900/5 hover:no-underline" @if(request()->routeIs($route.'*')) aria-current="page" @endif>{{ $label }}</a></li>
                    @endforeach
                </ul>
            </nav>
            <div class="hidden items-center gap-2 lg:flex">
                @auth
                    <a href="{{ route('app.dashboard') }}" class="btn btn-primary">Open dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-ghost">Sign in</a>
                    <a href="{{ route('register') }}" class="btn btn-primary">Create free account</a>
                @endauth
            </div>
            <button type="button" class="btn btn-ghost btn-icon lg:hidden" data-toggle="mobile-nav" aria-expanded="false" aria-controls="mobile-nav" aria-label="Open menu"><x-icon name="menu" /></button>
        </div>
        <nav id="mobile-nav" class="border-t border-line bg-white lg:hidden" aria-label="Mobile" hidden>
            <ul class="container-page flex flex-col py-3">
                @foreach($nav as [$route, $label])
                    <li><a href="{{ route($route) }}" class="nav-link">{{ $label }}</a></li>
                @endforeach
                <li class="mt-3 flex flex-col gap-2 border-t border-line pt-3">
                    @auth
                        <a href="{{ route('app.dashboard') }}" class="btn btn-primary">Open dashboard</a>
                    @else
                        <a href="{{ route('register') }}" class="btn btn-primary">Create free account</a>
                        <a href="{{ route('login') }}" class="btn btn-secondary">Sign in</a>
                    @endauth
                </li>
            </ul>
        </nav>
    </header>
    @include('partials.flash')
    <main id="main" tabindex="-1">{{ $slot }}</main>
    <footer class="mt-24 border-t border-line bg-white">
        <div class="container-page grid gap-10 py-12 sm:grid-cols-2 lg:grid-cols-5">
            <div class="lg:col-span-2">
                <x-logo />
                <p class="mt-3 max-w-sm text-sm text-muted">TrivCash explains credit card rewards and travel redemptions using published card terms. It is an information tool, not a bank, lender or financial adviser.</p>
                <p class="mt-3 text-xs text-muted">Card names and trademarks belong to their owners. TrivCash is not affiliated with any issuer unless stated on the listing.</p>
            </div>
            @foreach([
                'Product' => [['features', 'Features'], ['how-it-works', 'How it works'], ['cards.index', 'Card discovery'], ['calculator', 'Rewards calculator'], ['travel-rewards', 'Travel rewards'], ['pricing', 'Pricing']],
                'Company' => [['about', 'About'], ['contact', 'Contact and support'], ['faq', 'FAQ']],
                'Legal' => [['privacy', 'Privacy policy'], ['terms', 'Terms and conditions'], ['disclaimer', 'Risk and financial disclaimer'], ['affiliate-disclosure', 'Affiliate disclosure']],
            ] as $heading => $links)
                <nav aria-label="{{ $heading }}">
                    <h2 class="text-sm font-semibold">{{ $heading }}</h2>
                    <ul class="mt-3 space-y-2 text-sm">
                        @foreach($links as [$route, $label])
                            <li><a href="{{ route($route) }}" class="text-muted hover:text-ink-900">{{ $label }}</a></li>
                        @endforeach
                    </ul>
                </nav>
            @endforeach
        </div>
        <div class="border-t border-line">
            <p class="container-page py-5 text-xs text-muted">© {{ now()->year }} TrivCash. Estimates only; always confirm terms with your card issuer or loyalty programme.</p>
        </div>
    </footer>
</x-layouts.base>
