@props(['title', 'subtitle' => null, 'eyebrow' => null])
<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div class="min-w-0">
        @if($eyebrow)<p class="eyebrow mb-1">{{ $eyebrow }}</p>@endif
        <h1 class="page-title break-anywhere">{{ $title }}</h1>
        @if($subtitle)<p class="mt-1 max-w-2xl text-[15px] text-muted">{{ $subtitle }}</p>@endif
    </div>
    @isset($actions)<div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>@endisset
</div>
