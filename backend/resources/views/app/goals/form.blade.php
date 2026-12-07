<x-layouts.app :title="$goal ? 'Edit goal' : 'New goal'">
    <x-ui.page-header :title="$goal ? 'Edit '.$goal->title : 'New travel goal'" />
    <form method="POST" action="{{ $goal ? route('app.goals.update', $goal) : route('app.goals.store') }}" class="card card-pad max-w-2xl space-y-5">
        @csrf @if($goal) @method('PUT') @endif
        <x-ui.field name="title" label="Goal" :value="$goal?->title" required maxlength="120" placeholder="Return flight to Singapore" />
        <div class="form-grid">
            <x-ui.field name="destination" label="Destination" :value="$goal?->destination" maxlength="120" />
            <x-ui.field name="target_date" label="Target date" type="date" :value="$goal?->target_date?->toDateString()" />
            <x-ui.field name="target_programme_id" label="Programme you will redeem in" type="select" required>
                <option value="">Choose…</option>@foreach($programmes as $type => $list)<optgroup label="{{ ucfirst($type) }}">@foreach($list as $p)<option value="{{ $p->id }}" @selected(old('target_programme_id', $goal?->target_programme_id) == $p->id)>{{ $p->name }}</option>@endforeach</optgroup>@endforeach
            </x-ui.field>
            <x-ui.field name="target_points" label="Approximate points needed" type="number" min="1" :value="$goal?->target_points" required hint="Check the programme's award chart or search result." />
        </div>
        <fieldset class="fieldset"><legend class="legend">Balances that count towards this goal</legend>
            @if($accounts->isEmpty())<p class="text-sm text-muted">Add balances in <a href="{{ route('app.rewards.index') }}">Points &amp; miles</a> first.</p>@endif
            <div class="space-y-2">@foreach($accounts as $a)<label class="flex items-center gap-2 text-sm"><input type="checkbox" class="checkbox" name="loyalty_account_ids[]" value="{{ $a->id }}" @checked(in_array($a->id, old('loyalty_account_ids', $goal?->loyaltyAccounts->pluck('id')->all() ?? [])))>{{ $a->label ?: $a->programme->name }} <span class="text-muted">({{ $a->balance_points === null ? 'no balance' : number_format($a->balance_points) }})</span></label>@endforeach</div>
        </fieldset>
        <x-ui.field name="notes" label="Notes" type="textarea" :value="$goal?->notes" maxlength="1000" rows="3" />
        <x-ui.checkbox name="reminder_enabled" label="Remind me 30 days before the target date" :checked="old('reminder_enabled', $goal?->reminder_enabled)" />
        @if($goal)<x-ui.field name="status" label="Status" type="select">@foreach(['active' => 'Active', 'achieved' => 'Achieved', 'archived' => 'Archived'] as $k => $v)<option value="{{ $k }}" @selected(old('status', $goal->status) === $k)>{{ $v }}</option>@endforeach</x-ui.field>@endif
        <div class="flex gap-2"><button class="btn btn-primary">Save goal</button><a href="{{ $goal ? route('app.goals.show', $goal) : route('app.goals.index') }}" class="btn btn-ghost">Cancel</a></div>
    </form>
    @if($goal)<form method="POST" action="{{ route('app.goals.destroy', $goal) }}" class="mt-6" data-confirm="Delete this goal?" data-confirm-label="Delete">@csrf @method('DELETE')<button class="btn btn-danger-outline"><x-icon name="trash" class="size-4" />Delete goal</button></form>@endif
</x-layouts.app>
