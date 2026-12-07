<x-layouts.admin title="Data freshness">
    <x-ui.page-header title="Data freshness and verification" :subtitle="'Items not verified in the last '.$warnDays.' days are shown to users with a warning. Rules older than '.$blockDays.' days are not used for recommendations.'" />
    <div class="space-y-6">
        @foreach([
            ['Published rule versions', $rules, fn ($v) => [$v->rule->cardProduct->name.' · '.$v->rule->name, route('admin.rules.show', $v->reward_rule_id), $v->last_verified_at]],
            ['Published card products', $products, fn ($p) => [$p->name, route('admin.resources.edit', ['card-products', $p->id]), $p->last_verified_at]],
            ['Active offers', $offers, fn ($o) => [$o->title, route('admin.resources.edit', ['offers', $o->id]), $o->last_verified_at]],
            ['Active transfer rules', $transfers, fn ($t) => [$t->fromProgramme->name.' → '.$t->toProgramme->name, route('admin.resources.edit', ['transfer-rules', $t->id]), $t->last_verified_at]],
        ] as [$label, $items, $map])
            <section class="card"><div class="card-header"><h2 class="card-title">{{ $label }} needing re-verification ({{ $items->count() }})</h2></div>
                @if($items->isEmpty())<div class="card-pad text-sm text-muted">All current.</div>@else
                <ul class="divide-y divide-line">@foreach($items as $i)@php [$name, $url, $at] = $map($i); @endphp<li class="flex flex-wrap items-center justify-between gap-2 px-6 py-2.5 text-sm"><a href="{{ $url }}">{{ $name }}</a><x-ui.verified :at="$at" /></li>@endforeach</ul>@endif
            </section>
        @endforeach
        <section class="card"><div class="card-header"><h2 class="card-title">Published cards with no live rules ({{ $productsWithoutRules->count() }})</h2></div>
            @if($productsWithoutRules->isEmpty())<div class="card-pad text-sm text-muted">None.</div>@else<ul class="divide-y divide-line">@foreach($productsWithoutRules as $p)<li class="px-6 py-2.5 text-sm"><a href="{{ route('admin.rules.create', ['product' => $p->id]) }}">{{ $p->name }}</a></li>@endforeach</ul>@endif
        </section>
        <section class="card"><div class="card-header"><h2 class="card-title">Recent source checks</h2></div>
            <div class="table-wrap"><table class="table table-compact"><thead><tr><th>When</th><th>Record</th><th>Outcome</th><th>By</th><th>Notes</th></tr></thead><tbody>
            @forelse($recentVerifications as $sv)<tr><td>{{ $sv->verified_at->format('j M Y H:i') }}</td><td>{{ class_basename($sv->verifiable_type) }} #{{ $sv->verifiable_id }}</td><td>{{ ucfirst($sv->outcome) }}</td><td>{{ $sv->admin?->name }}</td><td class="break-anywhere">{{ $sv->notes }}</td></tr>@empty<tr><td colspan="5" class="text-muted">No checks recorded.</td></tr>@endforelse
            </tbody></table></div>
        </section>
    </div>
</x-layouts.admin>
