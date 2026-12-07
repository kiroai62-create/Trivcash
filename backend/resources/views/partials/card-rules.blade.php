{{-- $product: CardProduct with rules.publishedVersion.(category|merchant) loaded --}}
@php $versions = $product->rules->map(fn ($r) => $r->publishedVersion?->setRelation('rule', $r))->filter(); @endphp
@if($versions->isEmpty())
    <x-ui.alert type="warning" title="No verified reward rules yet">TrivCash does not have verified reward rules for this card, so it cannot be used in comparisons. Check the issuer's official terms.@if($product->official_url) <a href="{{ $product->official_url }}" target="_blank" rel="noopener noreferrer nofollow">Official page</a>@endif</x-ui.alert>
@else
    <div class="table-wrap">
        <table class="table">
            <caption class="sr-only">Reward rules for {{ $product->name }}</caption>
            <thead><tr><th scope="col">Rule</th><th scope="col">Applies to</th><th scope="col">Rate</th><th scope="col">Conditions</th><th scope="col">Verification</th></tr></thead>
            <tbody>
            @foreach($versions as $v)
                <tr>
                    <td class="font-medium text-ink-900">{{ $v->rule->name }}</td>
                    <td>{{ $v->merchant?->name ?? $v->category?->name ?? ($v->international_only ? 'International spends' : 'All eligible spends') }}</td>
                    <td class="whitespace-nowrap">{{ $v->describe() }}</td>
                    <td class="text-[13px] text-muted">
                        @php $c = []; @endphp
                        @if($v->min_transaction_paise) @php $c[] = 'Min '.\App\Domain\Support\Money::format($v->min_transaction_paise, false); @endphp @endif
                        @if($v->cap_period !== 'none') @php $c[] = 'Cap '.($v->cap_points ? number_format($v->cap_points).' pts' : \App\Domain\Support\Money::format($v->cap_cashback_paise, false)).' per '.str_replace('_', ' ', $v->cap_period); @endphp @endif
                        @if($v->payment_methods) @php $c[] = 'Only: '.collect($v->payment_methods)->map(fn ($m) => \App\Domain\Rewards\PaymentMethod::label($m))->implode(', '); @endphp @endif
                        @if($v->excluded_payment_methods) @php $c[] = 'Excludes: '.collect($v->excluded_payment_methods)->map(fn ($m) => \App\Domain\Rewards\PaymentMethod::label($m))->implode(', '); @endphp @endif
                        @if($v->stacks_with_base) @php $c[] = 'In addition to base rate'; @endphp @endif
                        @if($v->effective_to) @php $c[] = 'Until '.$v->effective_to->format('j M Y'); @endphp @endif
                        {{ $c ? implode(' · ', $c) : '—' }}
                    </td>
                    <td><x-ui.verified :at="$v->last_verified_at" :source="$v->source_url" /></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif
