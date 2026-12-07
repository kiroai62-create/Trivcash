<x-layouts.app title="Comparison history">
    <x-ui.page-header title="Comparison history" :subtitle="'Kept for '.config('trivcash.privacy.comparison_retention_days').' days.'" />
    @if($comparisons->isEmpty())
        <x-ui.empty icon="scale" title="No comparisons yet" :action="route('app.compare.index')" action-label="Compare a purchase">Your comparisons will be listed here.</x-ui.empty>
    @else
        <div class="card table-wrap"><table class="table">
            <thead><tr><th>Date</th><th class="text-right">Amount</th><th>Purchase</th><th>Result</th><th><span class="sr-only">Open</span></th></tr></thead>
            <tbody>@foreach($comparisons as $c)
                <tr>
                    <td class="whitespace-nowrap">{{ $c->created_at->timezone('Asia/Kolkata')->format('j M Y, H:i') }}</td>
                    <td class="text-right">{{ \App\Domain\Support\Money::format($c->amount_paise) }}</td>
                    <td>{{ $c->merchant?->name ?? $c->category?->name ?? 'Uncategorised' }}<span class="block text-xs text-muted">{{ \App\Domain\Rewards\PaymentMethod::label($c->payment_method) }}</span></td>
                    <td>@switch($c->decision)@case('recommended')<x-ui.badge type="verified">{{ $c->bestCard?->name }}</x-ui.badge>@break @case('tentative')<x-ui.badge type="partial">Tentative: {{ $c->bestCard?->name }}</x-ui.badge>@break @default<x-ui.badge type="danger">Cannot determine</x-ui.badge>@endswitch</td>
                    <td class="text-right"><a href="{{ route('app.compare.show', $c) }}">View</a></td>
                </tr>
            @endforeach</tbody>
        </table></div>
        <div class="mt-4">{{ $comparisons->links() }}</div>
    @endif
</x-layouts.app>
