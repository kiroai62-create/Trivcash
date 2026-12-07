@props(['account'])
@switch($account->freshnessLabel())
    @case('connected')<x-ui.badge type="connected">Connected · verified source</x-ui.badge>@break
    @case('estimated')<x-ui.badge type="estimated">Estimated</x-ui.badge>@break
    @case('stale')<x-ui.badge type="stale">Stale · updated {{ $account->balance_as_of?->format('j M Y') ?? 'unknown' }}</x-ui.badge>@break
    @case('unavailable')<x-ui.badge type="unavailable">No balance entered</x-ui.badge>@break
    @default<x-ui.badge type="manual">Entered by you · {{ $account->balance_as_of?->format('j M Y') }}</x-ui.badge>
@endswitch
