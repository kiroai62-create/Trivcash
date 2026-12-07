<x-layouts.app title="Points and miles">
    @php $labels = ['card' => 'Card reward points', 'airline' => 'Airline miles', 'hotel' => 'Hotel points', 'other' => 'Other programmes']; @endphp
    <x-ui.page-header title="Points and miles" subtitle="Balances are grouped by programme. We do not add different programmes together because their points are not worth the same.">
        <x-slot:actions><a href="{{ route('app.rewards.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" />Add balance</a></x-slot:actions>
    </x-ui.page-header>
    <x-ui.alert type="info" class="mb-6">Balances here are entered by you. Automatic balance sync is not connected. Check your issuer or programme for the official balance.</x-ui.alert>
    @if($groups->isEmpty())
        <x-ui.empty icon="wallet" title="No balances yet" :action="route('app.rewards.create')" action-label="Add a balance">Add card points, airline miles or hotel points. You can add an expiry date and a reminder.</x-ui.empty>
    @else
        <div class="space-y-6">
            @foreach(['card', 'airline', 'hotel', 'other'] as $type)
                @continue(! isset($groups[$type]))
                <section class="card" aria-labelledby="grp-{{ $type }}">
                    <div class="card-header"><h2 id="grp-{{ $type }}" class="card-title">{{ $labels[$type] }}</h2></div>
                    <div class="table-wrap"><table class="table">
                        <thead><tr><th>Programme</th><th class="text-right">Balance</th><th>Status</th><th>Expiry</th><th><span class="sr-only">Actions</span></th></tr></thead>
                        <tbody>
                        @foreach($groups[$type] as $a)
                            <tr>
                                <td><a href="{{ route('app.rewards.show', $a) }}" class="font-medium text-ink-900">{{ $a->label ?: $a->programme->name }}</a>@if($a->label)<p class="text-xs text-muted">{{ $a->programme->name }}</p>@endif @if($a->userCard)<p class="text-xs text-muted">Linked to {{ $a->userCard->displayName() }}</p>@endif</td>
                                <td class="text-right text-base font-semibold">{{ $a->balance_points === null ? '—' : number_format($a->balance_points) }}</td>
                                <td><x-ui.balance-source :account="$a" /></td>
                                <td class="text-sm">{{ $a->expiry_date ? $a->expiry_date->format('j M Y') : '—' }}@if($a->expiring_points)<span class="block text-xs text-muted">{{ number_format($a->expiring_points) }} pts</span>@endif</td>
                                <td class="text-right"><a href="{{ route('app.rewards.edit', $a) }}" class="btn btn-ghost btn-sm">Update</a></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table></div>
                </section>
            @endforeach
        </div>
    @endif
</x-layouts.app>
