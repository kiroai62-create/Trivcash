@props(['icon' => 'info', 'title', 'action' => null, 'actionLabel' => null])
<div {{ $attributes->merge(['class' => 'empty']) }}>
    <span class="feature-icon"><x-icon :name="$icon" /></span>
    <h3 class="text-base font-semibold">{{ $title }}</h3>
    <div class="max-w-md text-sm text-muted">{{ $slot }}</div>
    @if($action)<a href="{{ $action }}" class="btn btn-primary mt-1"><x-icon name="plus" class="size-4" />{{ $actionLabel }}</a>@endif
</div>
