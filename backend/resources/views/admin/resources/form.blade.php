<x-layouts.admin :title="($item->exists ? 'Edit ' : 'New ').$r['singular']">
    @php
        use App\Domain\Support\Money;
        $val = function ($name, $f) use ($item) {
            $v = old($name, $item->{$name} ?? null);
            if (old($name) !== null) return $v;
            return match ($f['type']) {
                'money' => $v === null ? '' : Money::toRupeeString((int) $v),
                'bps' => $v === null ? '' : rtrim(rtrim(number_format($v / 100, 2, '.', ''), '0'), '.'),
                'datetime' => $v ? \Illuminate\Support\Carbon::parse($v)->format('Y-m-d\TH:i') : '',
                'date' => $v ? \Illuminate\Support\Carbon::parse($v)->format('Y-m-d') : '',
                default => $v,
            };
        };
    @endphp
    <x-ui.page-header :title="($item->exists ? 'Edit ' : 'New ').$r['singular']" :subtitle="$item->exists ? '#'.$item->id : null" />
    @isset($r['notice'])<x-ui.alert type="warning" class="mb-4">{{ $r['notice'] }}</x-ui.alert>@endisset
    @if(! empty($r['reauth']))<x-ui.alert type="info" class="mb-4">Saving changes here requires you to confirm your password and a verification code.</x-ui.alert>@endif
    <form method="POST" action="{{ $item->exists ? route('admin.resources.update', [$r['key'], $item->id]) : route('admin.resources.store', $r['key']) }}" class="card card-pad space-y-5">
        @csrf @if($item->exists) @method('PUT') @endif
        <div class="form-grid">
        @foreach($r['fields'] as $name => $f)
            @php $wide = in_array($f['type'], ['textarea', 'markdown', 'many', 'tags', 'multi_enum']); @endphp
            <div class="{{ $wide ? 'sm:col-span-2' : '' }}">
            @switch($f['type'])
                @case('textarea') @case('markdown')
                    <x-ui.field :name="$name" :label="$f['label']" type="textarea" :value="$val($name, $f)" :rows="$f['type'] === 'markdown' ? 14 : 4" :hint="$f['hint'] ?? null" />@break
                @case('checkbox')
                    <x-ui.checkbox :name="$name" :label="$f['label']" :checked="(bool) old($name, $item->{$name} ?? ($name === 'is_active' || $name === 'irreversible' || $name === 'enabled'))" />@break
                @case('select')
                    <x-ui.field :name="$name" :label="$f['label']" type="select">@foreach($f['options'] as $k => $v)<option value="{{ $k }}" @selected((string) old($name, $item->{$name}) === (string) $k)>{{ $v }}</option>@endforeach</x-ui.field>@break
                @case('bool_nullable')
                    @php $cur = old($name, $item->{$name} === null ? '' : ($item->{$name} ? '1' : '0')); @endphp
                    <x-ui.field :name="$name" :label="$f['label']" type="select">@foreach($f['options'] as $k => $v)<option value="{{ $k }}" @selected((string) $cur === (string) $k)>{{ $v }}</option>@endforeach</x-ui.field>@break
                @case('belongs_to')
                    <x-ui.field :name="$name" :label="$f['label']" type="select"><option value="">—</option>@foreach($options[$name] as $id => $label)<option value="{{ $id }}" @selected((string) old($name, $item->{$name}) === (string) $id)>{{ $label }}</option>@endforeach</x-ui.field>@break
                @case('many')
                    @php $selected = old($name, $item->exists ? $item->{$name}()->pluck((new $f['model'])->getTable().'.id')->all() : []); @endphp
                    <fieldset class="fieldset"><legend class="legend">{{ $f['label'] }}</legend><div class="grid max-h-56 gap-1.5 overflow-y-auto sm:grid-cols-2 lg:grid-cols-3">@foreach($options[$name] as $id => $label)<label class="flex items-center gap-2 text-sm"><input type="checkbox" class="checkbox" name="{{ $name }}[]" value="{{ $id }}" @checked(in_array($id, $selected))>{{ $label }}</label>@endforeach</div></fieldset>@break
                @case('tags')
                    @php $selected = old($name, $item->exists ? $item->tags()->pluck('tag')->all() : []); @endphp
                    <fieldset class="fieldset"><legend class="legend">{{ $f['label'] }}</legend><div class="flex flex-wrap gap-4">@foreach($f['options'] as $k => $label)<label class="flex items-center gap-2 text-sm"><input type="checkbox" class="checkbox" name="{{ $name }}[]" value="{{ $k }}" @checked(in_array($k, $selected))>{{ $label }}</label>@endforeach</div></fieldset>@break
                @case('multi_enum')
                    @php $selected = old($name, $item->{$name} ?? []); @endphp
                    <fieldset class="fieldset"><legend class="legend">{{ $f['label'] }}</legend><div class="flex flex-wrap gap-4">@foreach($f['options'] as $k => $label)<label class="flex items-center gap-2 text-sm"><input type="checkbox" class="checkbox" name="{{ $name }}[]" value="{{ $k }}" @checked(in_array($k, $selected ?? []))>{{ $label }}</label>@endforeach</div></fieldset>@break
                @case('money')
                    <x-ui.field :name="$name" :label="$f['label']" prefix="₹" inputmode="decimal" :value="$val($name, $f)" :hint="$f['hint'] ?? null" />@break
                @case('bps')
                    <x-ui.field :name="$name" :label="$f['label']" type="number" step="0.01" min="0" max="100" :value="$val($name, $f)" :hint="$f['hint'] ?? 'Percent, e.g. 3.5'" />@break
                @case('datetime')
                    <x-ui.field :name="$name" :label="$f['label']" type="datetime-local" :value="$val($name, $f)" :hint="$f['hint'] ?? null" />@break
                @case('date')
                    <x-ui.field :name="$name" :label="$f['label']" type="date" :value="$val($name, $f)" />@break
                @case('number') @case('decimal')
                    <x-ui.field :name="$name" :label="$f['label']" type="number" :step="$f['type'] === 'decimal' ? '0.0001' : '1'" :value="$val($name, $f)" :hint="$f['hint'] ?? null" />@break
                @default
                    <x-ui.field :name="$name" :label="$f['label']" :type="$f['type'] === 'url' ? 'url' : 'text'" :value="$val($name, $f)" :hint="$f['hint'] ?? null" />
            @endswitch
            </div>
        @endforeach
        </div>
        <div class="flex flex-wrap gap-2"><button class="btn btn-primary">Save</button><a href="{{ route('admin.resources.index', $r['key']) }}" class="btn btn-ghost">Cancel</a></div>
    </form>
    @if($item->exists && isset($r['verifiable']))
        <form method="POST" action="{{ route('admin.resources.verify', [$r['key'], $item->id]) }}" class="card card-pad mt-6 space-y-4">
            @csrf
            <h2 class="font-semibold">Record a source check</h2>
            <p class="text-sm text-muted">Open the official source and record what you found. "Confirmed" sets the verification date to now.</p>
            <div class="form-grid">
                <x-ui.field name="outcome" label="Outcome" type="select"><option value="confirmed">Confirmed: matches the source</option><option value="changed">Changed: source differs (edit this record)</option><option value="unreachable">Source unreachable</option></x-ui.field>
                <x-ui.field name="notes" label="Notes" />
            </div>
            <button class="btn btn-secondary"><x-icon name="check-circle" class="size-4" />Record check</button>
        </form>
    @endif
    @if($item->exists)
        <form method="POST" action="{{ route('admin.resources.destroy', [$r['key'], $item->id]) }}" class="mt-6" data-confirm="Delete this {{ $r['singular'] }}? This cannot be undone." data-confirm-label="Delete">@csrf @method('DELETE')<button class="btn btn-danger-outline"><x-icon name="trash" class="size-4" />Delete</button></form>
    @endif
</x-layouts.admin>
