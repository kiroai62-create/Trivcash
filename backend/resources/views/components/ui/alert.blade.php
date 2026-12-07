@props(['type' => 'info', 'title' => null])
@php $icons = ['info' => 'info', 'success' => 'check-circle', 'warning' => 'alert', 'danger' => 'x-circle', 'neutral' => 'info']; @endphp
<div {{ $attributes->merge(['class' => "alert alert-{$type}"]) }} role="{{ in_array($type, ['danger', 'warning']) ? 'alert' : 'status' }}">
    <x-icon :name="$icons[$type] ?? 'info'" class="mt-0.5 size-5 shrink-0" />
    <div class="min-w-0 flex-1">
        @if($title)<p class="font-semibold">{{ $title }}</p>@endif
        <div class="break-anywhere">{{ $slot }}</div>
    </div>
</div>
