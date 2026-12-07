@props(['at' => null, 'source' => null, 'warnDays' => null])
@php
    $warnDays ??= (int) config('trivcash.rules.stale_warning_days');
    $age = $at ? (int) $at->diffInDays(now()) : null;
@endphp
<span class="inline-flex flex-wrap items-center gap-1.5">
    @if($at === null)
        <x-ui.badge type="unverified">Not verified</x-ui.badge>
    @elseif($age > $warnDays)
        <x-ui.badge type="stale">Last checked {{ $at->format('j M Y') }} · may be outdated</x-ui.badge>
    @else
        <x-ui.badge type="verified">Verified {{ $at->format('j M Y') }}</x-ui.badge>
    @endif
    @if($source)
        <a href="{{ $source }}" class="inline-flex items-center gap-1 text-xs" rel="noopener noreferrer nofollow" target="_blank">Official source<x-icon name="external" class="size-3" /><span class="sr-only">(opens in a new tab)</span></a>
    @endif
</span>
