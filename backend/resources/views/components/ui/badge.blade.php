@props(['type' => 'neutral', 'icon' => null])
@php
$map = [
    'verified' => ['badge-verified', 'check-circle'],
    'connected' => ['badge-verified', 'link'],
    'live' => ['badge-verified', 'activity'],
    'estimate' => ['badge-estimate', 'calculator'],
    'estimated' => ['badge-estimate', 'calculator'],
    'cached' => ['badge-estimate', 'clock'],
    'stale' => ['badge-stale', 'clock'],
    'partial' => ['badge-stale', 'alert'],
    'warning' => ['badge-stale', 'alert'],
    'manual' => ['badge-manual', 'edit'],
    'unverified' => ['badge-stale', 'alert'],
    'unavailable' => ['badge-neutral', 'eye-off'],
    'danger' => ['badge-danger', 'x-circle'],
    'sponsored' => ['badge-sponsored', 'tag'],
    'demo' => ['badge-demo', 'flag'],
    'brand' => ['badge-brand', null],
    'neutral' => ['badge-neutral', null],
];
[$cls, $defaultIcon] = $map[$type] ?? $map['neutral'];
$icon ??= $defaultIcon;
@endphp
<span {{ $attributes->merge(['class' => "badge {$cls}"]) }}>@if($icon)<x-icon :name="$icon" class="size-3.5" />@endif{{ $slot }}</span>
