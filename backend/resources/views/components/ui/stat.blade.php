@props(['label', 'value', 'hint' => null])
<div {{ $attributes->merge(['class' => 'card card-pad']) }}>
    <p class="stat-label">{{ $label }}</p>
    <p class="stat-value">{{ $value }}</p>
    @if($hint)<p class="mt-1 text-[13px] text-muted">{{ $hint }}</p>@endif
    {{ $slot }}
</div>
