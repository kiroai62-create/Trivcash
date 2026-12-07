@props(['name', 'label', 'checked' => false, 'hint' => null, 'value' => '1', 'id' => null])
@php $id = $id ?? 'c_'.str_replace(['[', ']', '.'], '_', $name).'_'.$value; @endphp
<div class="flex items-start gap-3">
    <input type="checkbox" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}" class="checkbox mt-0.5" @checked($checked) {{ $attributes }}>
    <div>
        <label for="{{ $id }}" class="text-sm font-medium text-ink-900">{{ $label }}</label>
        @if($hint)<p class="hint">{{ $hint }}</p>@endif
        @error($name)<p class="error-text">{{ $message }}</p>@enderror
    </div>
</div>
