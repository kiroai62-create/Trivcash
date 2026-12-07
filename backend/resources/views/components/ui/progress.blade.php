@props(['value', 'label'])
<progress class="tc-progress" max="100" value="{{ max(0, min(100, (int) $value)) }}" aria-label="{{ $label }}">{{ (int) $value }}%</progress>
