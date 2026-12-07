<x-layouts.app :title="$account ? 'Update balance' : 'Add balance'">
    <x-ui.page-header :title="$account ? 'Update '.($account->label ?: $account->programme->name) : 'Add a points or miles balance'" subtitle="Enter the balance shown by your bank or programme. It will be labelled as entered by you." />
    <form method="POST" action="{{ $account ? route('app.rewards.update', $account) : route('app.rewards.store') }}" class="card card-pad max-w-2xl space-y-5">
        @csrf @if($account) @method('PUT') @endif
        <x-ui.field name="reward_programme_id" label="Programme" type="select" required>
            <option value="">Choose…</option>
            @foreach($programmes as $type => $list)<optgroup label="{{ ucfirst($type) }}">@foreach($list as $p)<option value="{{ $p->id }}" @selected(old('reward_programme_id', $account?->reward_programme_id ?? request('programme')) == $p->id)>{{ $p->name }}@if($p->is_demo) [demo]@endif</option>@endforeach</optgroup>@endforeach
        </x-ui.field>
        <x-ui.field name="user_card_id" label="Linked card (optional)" type="select">
            <option value="">None</option>
            @foreach($cards as $c)<option value="{{ $c->id }}" @selected(old('user_card_id', $account?->user_card_id ?? request('card')) == $c->id)>{{ $c->displayName() }}</option>@endforeach
        </x-ui.field>
        <x-ui.field name="label" label="Label (optional)" :value="$account?->label" maxlength="80" hint="Useful if you have two accounts in the same programme." />
        <div class="form-grid">
            <x-ui.field name="balance_points" label="Current balance (points)" type="number" min="0" :value="$account?->balance_points" inputmode="numeric" />
            <x-ui.field name="balance_as_of" label="Balance as of" type="date" :value="$account?->balance_as_of?->toDateString() ?? now()->toDateString()" max="{{ now()->toDateString() }}" />
        </div>
        <fieldset class="fieldset space-y-4"><legend class="legend">Expiry (optional)</legend>
            <div class="form-grid">
                <x-ui.field name="expiring_points" label="Points expiring" type="number" min="0" :value="$account?->expiring_points" />
                <x-ui.field name="expiry_date" label="Expiry date" type="date" :value="$account?->expiry_date?->toDateString()" />
            </div>
            <x-ui.checkbox name="expiry_reminder" label="Remind me 14 days before they expire" :checked="old('expiry_reminder', $account?->expiry_reminder)" />
        </fieldset>
        <x-ui.field name="note" label="Note for history (optional)" maxlength="255" hint="For example 'After statement on 5 Dec'." />
        <div class="flex gap-2"><button class="btn btn-primary">Save balance</button><a href="{{ $account ? route('app.rewards.show', $account) : route('app.rewards.index') }}" class="btn btn-ghost">Cancel</a></div>
    </form>
    @if($account)
        <form method="POST" action="{{ route('app.rewards.destroy', $account) }}" class="mt-6" data-confirm="Delete this balance and its history?" data-confirm-label="Delete">@csrf @method('DELETE')<button class="btn btn-danger-outline"><x-icon name="trash" class="size-4" />Delete balance</button></form>
    @endif
</x-layouts.app>
