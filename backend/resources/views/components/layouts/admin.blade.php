@props(['title' => null])
@php
$admin = auth('admin')->user();
$sections = [
    'Overview' => [
        ['admin.dashboard', 'Dashboard', 'home', 'dashboard.view'],
        ['admin.freshness', 'Data freshness', 'clock', 'catalogue.view'],
    ],
    'Catalogue' => [
        ['admin.resources.index', 'Card issuers', 'database', 'catalogue.view', ['resource' => 'issuers']],
        ['admin.resources.index', 'Card networks', 'card', 'catalogue.view', ['resource' => 'networks']],
        ['admin.resources.index', 'Card products', 'card', 'catalogue.view', ['resource' => 'card-products']],
        ['admin.rules.index', 'Reward rules', 'scale', 'rules.view'],
        ['admin.resources.index', 'Reward programmes', 'wallet', 'catalogue.view', ['resource' => 'programmes']],
        ['admin.resources.index', 'Transfer partners', 'plane', 'catalogue.view', ['resource' => 'transfer-rules']],
        ['admin.resources.index', 'Spending categories', 'layers', 'catalogue.view', ['resource' => 'categories']],
        ['admin.resources.index', 'Merchants', 'tag', 'catalogue.view', ['resource' => 'merchants']],
        ['admin.resources.index', 'Offers', 'tag', 'offers.manage', ['resource' => 'offers']],
        ['admin.resources.index', 'Gift card details', 'gift', 'offers.manage', ['resource' => 'gift-cards']],
    ],
    'Business' => [
        ['admin.resources.index', 'Plans', 'file', 'plans.manage', ['resource' => 'plans']],
        ['admin.resources.index', 'Plan entitlements', 'list', 'plans.manage', ['resource' => 'entitlements']],
        ['admin.resources.index', 'Affiliate partners', 'link', 'partners.manage', ['resource' => 'partners']],
        ['admin.resources.index', 'Sponsored placements', 'tag', 'partners.manage', ['resource' => 'placements']],
    ],
    'Customers' => [
        ['admin.users.index', 'Users', 'users', 'users.view'],
        ['admin.support.index', 'Support tickets', 'lifebuoy', 'support.view'],
    ],
    'Content' => [
        ['admin.resources.index', 'Pages', 'file', 'content.manage', ['resource' => 'pages']],
        ['admin.resources.index', 'FAQs', 'list', 'content.manage', ['resource' => 'faqs']],
        ['admin.resources.index', 'Announcements', 'bell', 'announcements.manage', ['resource' => 'announcements']],
    ],
    'Platform' => [
        ['admin.integrations.index', 'Integrations', 'activity', 'integrations.view'],
        ['admin.flags.index', 'Feature flags', 'flag', 'flags.manage'],
        ['admin.jobs.index', 'Background jobs', 'refresh', 'jobs.view'],
        ['admin.audit.index', 'Audit log', 'shield', 'audit.view'],
        ['admin.admins.index', 'Admins & roles', 'key', 'admins.manage'],
    ],
];
@endphp
<x-layouts.base :title="($title ? $title.' · ' : '').'Admin'" :noindex="true">
    <div class="min-h-screen lg:grid lg:grid-cols-[16rem_minmax(0,1fr)]">
        <aside id="admin-sidebar" class="fixed inset-y-0 left-0 z-40 hidden w-72 overflow-y-auto bg-ink-950 text-white lg:static lg:block lg:w-auto" aria-label="Admin navigation">
            <div class="flex h-16 items-center justify-between border-b border-white/10 px-5">
                <a href="{{ route('admin.dashboard') }}" class="text-white no-underline hover:no-underline"><x-logo mono class="h-7 text-ink-800" /><span class="ml-1 rounded bg-accent-500 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-ink-950">Admin</span></a>
                <button type="button" class="btn btn-icon text-white lg:hidden" data-toggle="admin-sidebar" aria-expanded="true" aria-label="Close menu"><x-icon name="x" /></button>
            </div>
            <nav class="px-3 pb-6">
                @foreach($sections as $heading => $links)
                    @php $visible = array_filter($links, fn ($l) => $admin->hasPermission($l[3])); @endphp
                    @if($visible)
                        <p class="px-3 pt-5 pb-1 text-[11px] font-semibold uppercase tracking-[0.12em] text-white/50">{{ $heading }}</p>
                        <ul class="space-y-0.5">
                            @foreach($visible as $l)
                                @php $params = $l[4] ?? []; $active = request()->routeIs($l[0]) && (! $params || request()->route('resource') === $params['resource']); @endphp
                                <li><a href="{{ route($l[0], $params) }}" class="flex min-h-9 items-center gap-3 rounded-lg px-3 py-1.5 text-sm text-white/80 no-underline hover:bg-white/10 hover:text-white hover:no-underline {{ $active ? 'bg-white/10 text-white' : '' }}" @if($active) aria-current="page" @endif><x-icon :name="$l[2]" class="size-4 shrink-0" />{{ $l[1] }}</a></li>
                            @endforeach
                        </ul>
                    @endif
                @endforeach
            </nav>
        </aside>
        <div class="flex min-w-0 flex-col">
            <header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-3 border-b border-line bg-white px-4 sm:px-6">
                <button type="button" class="btn btn-ghost btn-icon lg:hidden" data-toggle="admin-sidebar" aria-expanded="false" aria-controls="admin-sidebar" aria-label="Open menu"><x-icon name="menu" /></button>
                <p class="hidden text-sm text-muted sm:block">Signed in as <strong class="text-ink-900">{{ $admin->name }}</strong> · {{ $admin->roles->pluck('name')->implode(', ') ?: 'No role' }}</p>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button class="btn btn-secondary btn-sm"><x-icon name="logout" class="size-4" />Sign out</button>
                </form>
            </header>
            @include('partials.flash')
            <main id="main" tabindex="-1" class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                <div class="mx-auto w-full max-w-7xl">
                    @if($errors->any())
                        <x-ui.alert type="danger" title="Please fix the highlighted fields" class="mb-5">
                            <ul class="list-disc pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                        </x-ui.alert>
                    @endif
                    {{ $slot }}
                </div>
            </main>
        </div>
    </div>
</x-layouts.base>
