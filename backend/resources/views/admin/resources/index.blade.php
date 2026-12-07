<x-layouts.admin :title="$r['label']">
    <x-ui.page-header :title="$r['label']">
        <x-slot:actions>@if($canManage)<a href="{{ route('admin.resources.create', $r['key']) }}" class="btn btn-primary"><x-icon name="plus" class="size-4" />New {{ $r['singular'] }}</a>@endif</x-slot:actions>
    </x-ui.page-header>
    @isset($r['notice'])<x-ui.alert type="warning" class="mb-4">{{ $r['notice'] }}</x-ui.alert>@endisset
    @if(! empty($r['search']))
        <form method="GET" class="mb-4 flex max-w-md gap-2" role="search"><input name="q" value="{{ request('q') }}" class="input" placeholder="Search {{ strtolower($r['label']) }}" aria-label="Search"><button class="btn btn-secondary">Search</button></form>
    @endif
    <div class="card table-wrap">
        <table class="table">
            <thead><tr>@foreach($r['columns'] as $col => $label)<th scope="col">{{ $label }}</th>@endforeach<th><span class="sr-only">Actions</span></th></tr></thead>
            <tbody>
                @forelse($items as $item)
                    <tr>
                        @foreach($r['columns'] as $col => $label)
                            <td class="break-anywhere">@if(in_array($col, ['last_verified_at', 'value_verified_at']))<x-ui.verified :at="$item->{$col}" />@elseif($col === 'is_demo' && $item->is_demo)<x-ui.badge type="demo">Demo</x-ui.badge>@else{{ \App\Http\Controllers\Admin\ResourceController::displayValue($item, $col) }}@endif</td>
                        @endforeach
                        <td class="whitespace-nowrap text-right">@if($canManage)<a href="{{ route('admin.resources.edit', [$r['key'], $item->id]) }}" class="btn btn-ghost btn-sm">Edit</a>@endif @if($r['key'] === 'card-products')<a href="{{ route('admin.rules.index', ['product' => $item->id]) }}" class="btn btn-ghost btn-sm">Rules</a>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="{{ count($r['columns']) + 1 }}" class="py-10 text-center text-muted">Nothing here yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $items->links() }}</div>
</x-layouts.admin>
