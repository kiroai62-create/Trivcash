@props(['class' => 'h-8', 'mono' => false])
{{-- Original TrivCash mark: a rising route arc over a horizon, forming a "T". --}}
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2']) }}>
    <svg class="{{ $class }} w-auto" viewBox="0 0 40 40" aria-hidden="true" focusable="false">
        <rect width="40" height="40" rx="11" fill="{{ $mono ? 'currentColor' : '#0b1f33' }}"/>
        <path d="M9 25.5c6-10.5 16-13.5 22-12" fill="none" stroke="#3cb39b" stroke-width="3" stroke-linecap="round"/>
        <circle cx="31" cy="13.5" r="3" fill="#f0b43c"/>
        <path d="M12 29.5h16" stroke="#ffffff" stroke-width="3" stroke-linecap="round"/>
        <path d="M20 19.5v10" stroke="#ffffff" stroke-width="3" stroke-linecap="round"/>
    </svg>
    <span class="text-[1.15rem] font-bold tracking-tight {{ $mono ? '' : 'text-ink-900' }}">Triv<span class="text-brand-600">Cash</span></span>
</span>
