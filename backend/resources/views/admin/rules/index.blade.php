<x-layouts.admin title="Reward rules">
    <x-ui.page-header title="Reward rules" subtitle="Each rule is versioned. Drafts need a source and verification date, then a different admin publishes them.">
        <x-slot:actions>@if(auth('admin')->user()->hasPermission('rules.edit'))<a href="{{ route('admin.rules.create', ['product' => request('product')]) }}" class="btn btn-primary"><x-icon name="plus" class="size-4" />New rule</a>@endif</x-slot:actions>
    </x-ui.page-header>
    <form method="GET" class="mb-4 flex flex-wrap gap-2">
        <select name="product" class="input max-w-xs" aria-label="Card product"><option value="">All cards</option>@foreach($products as $p)<option value="{{ $p->id }}" @selected(request('product') == $p->id)>{{ $p->name }}</option>@endforeach</select>
        <select name="status" class="input max-w-xs" aria-label="Status"><option value="">Any status</option>@foreach(['draft', 'in_review', 'published', 'superseded', 'disabled', 'rejected'] as $s)<option value="{{ $s }}" @selected($status === $s)>{{ ucfirst(str_replace('_', ' ', $s)) }}</option>@endforeach</select>
        <button class="btn btn-secondary">Filter</button>
    </form>
    <div class="card table-wrap"><table class="table">
        <thead><tr><th>Card</th><th>Rule</th><th>Live version</th><th>Latest version</th><th>Verified</th><th></th></tr></thead>
        <tbody>
        @forelse($rules as $rule)
            <tr>
                <td>{{ $rule->cardProduct->issuer->name }} {{ $rule->cardProduct->name }}</td>
                <td class="font-medium">{{ $rule->name }}</td>
                <td>@if($rule->publishedVersion)v{{ $rule->publishedVersion->version }} · {{ $rule->publishedVersion->describe() }}@else<x-ui.badge type="unavailable">None</x-ui.badge>@endif</td>
                <td>v{{ $rule->latestVersion?->version }} <span class="badge badge-neutral">{{ str_replace('_', ' ', $rule->latestVersion?->status) }}</span></td>
                <td>@if($rule->publishedVersion)<x-ui.verified :at="$rule->publishedVersion->last_verified_at" />@endif</td>
                <td class="text-right"><a href="{{ route('admin.rules.show', $rule) }}" class="btn btn-ghost btn-sm">Open</a></td>
            </tr>
        @empty
            <tr><td colspan="6" class="py-10 text-center text-muted">No rules yet.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="mt-4">{{ $rules->links() }}</div>
</x-layouts.admin>
