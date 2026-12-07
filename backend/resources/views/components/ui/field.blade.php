@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'required' => false, 'prefix' => null, 'id' => null])
@php
    $id = $id ?? 'f_'.str_replace(['[', ']', '.'], '_', $name);
    $errKey = str_replace(['[', ']'], ['.', ''], $name);
    $hasError = $errors->has($errKey);
    $describedBy = trim(($hint ? $id.'_hint ' : '').($hasError ? $id.'_error' : ''));
    $current = old($errKey, $value);
@endphp
<div class="field">
    <label for="{{ $id }}" class="label">{{ $label }}@if($required)<span class="text-red-700" aria-hidden="true"> *</span>@endif</label>
    @if($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" @if($required) required @endif aria-invalid="{{ $hasError ? 'true' : 'false' }}" @if($describedBy) aria-describedby="{{ $describedBy }}" @endif {{ $attributes->merge(['class' => 'input']) }}>{{ $current }}</textarea>
    @elseif($type === 'select')
        <select id="{{ $id }}" name="{{ $name }}" @if($required) required @endif aria-invalid="{{ $hasError ? 'true' : 'false' }}" @if($describedBy) aria-describedby="{{ $describedBy }}" @endif {{ $attributes->merge(['class' => 'input']) }}>
            {{ $slot }}
        </select>
    @elseif($prefix)
        <div class="input-group">
            <span class="input-addon" aria-hidden="true">{{ $prefix }}</span>
            <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ $current }}" @if($required) required @endif aria-invalid="{{ $hasError ? 'true' : 'false' }}" @if($describedBy) aria-describedby="{{ $describedBy }}" @endif {{ $attributes->merge(['class' => 'input']) }}>
        </div>
    @else
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ $type === 'password' ? '' : $current }}" @if($required) required @endif aria-invalid="{{ $hasError ? 'true' : 'false' }}" @if($describedBy) aria-describedby="{{ $describedBy }}" @endif {{ $attributes->merge(['class' => 'input']) }}>
    @endif
    @if($hint)<p id="{{ $id }}_hint" class="hint">{{ $hint }}</p>@endif
    @error($errKey)<p id="{{ $id }}_error" class="error-text"><x-icon name="alert" class="mt-0.5 size-3.5 shrink-0" />{{ $message }}</p>@enderror
</div>
