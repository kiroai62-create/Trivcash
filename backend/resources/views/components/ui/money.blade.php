@props(['paise', 'paiseShown' => true])
<span {{ $attributes->merge(['class' => 'tabular']) }}>{{ \App\Domain\Support\Money::format($paise, $paiseShown) }}</span>
