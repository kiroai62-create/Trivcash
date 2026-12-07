<x-layouts.admin title="New reward rule">
    <x-ui.page-header title="New reward rule" subtitle="Creates version 1 as a draft." />
    <form method="POST" action="{{ route('admin.rules.store') }}" class="card card-pad space-y-5">
        @csrf
        <div class="form-grid">
            <x-ui.field name="card_product_id" label="Card product" type="select" required><option value="">Choose…</option>@foreach($products as $p)<option value="{{ $p->id }}" @selected(old('card_product_id', $productId) == $p->id)>{{ $p->issuer->name }} {{ $p->name }}</option>@endforeach</x-ui.field>
            <x-ui.field name="name" label="Rule name" required maxlength="160" placeholder="e.g. Base rate, Dining 5x, Fuel exclusion" />
        </div>
        @include('admin.rules._fields')
        <button class="btn btn-primary">Create draft</button>
    </form>
</x-layouts.admin>
