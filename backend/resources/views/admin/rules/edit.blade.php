<x-layouts.admin :title="'Edit draft v'.$version->version">
    <x-ui.page-header :title="$version->rule->name.' · draft v'.$version->version" :subtitle="$version->rule->cardProduct->name" />
    @if($version->status === 'rejected' && $version->review_notes)<x-ui.alert type="warning" title="Reviewer notes" class="mb-4">{{ $version->review_notes }}</x-ui.alert>@endif
    <form method="POST" action="{{ route('admin.rules.versions.update', $version) }}" class="card card-pad space-y-5">
        @csrf @method('PUT')
        @include('admin.rules._fields')
        <div class="flex gap-2"><button class="btn btn-primary">Save draft</button><a href="{{ route('admin.rules.show', $version->reward_rule_id) }}" class="btn btn-ghost">Back</a></div>
    </form>
</x-layouts.admin>
