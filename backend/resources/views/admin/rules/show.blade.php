<x-layouts.admin :title="$rule->name">
    @php $admin = auth('admin')->user(); @endphp
    <x-ui.page-header :eyebrow="$rule->cardProduct->issuer->name.' '.$rule->cardProduct->name" :title="$rule->name" />
    @if($test)
        <section class="card card-pad mb-6"><h2 class="mb-3 font-semibold">Test result for v{{ $test['version'] }} (not saved)</h2>@include('partials.comparison-result', ['result' => $test['result']])</section>
    @endif
    <div class="space-y-4">
        @foreach($rule->versions as $v)
            <article class="card">
                <div class="card-header">
                    <div><h2 class="card-title">Version {{ $v->version }} · {{ $v->describe() }}</h2>
                        <p class="card-subtitle">{{ $v->merchant?->name ?? $v->category?->name ?? 'All eligible spends' }} · created by {{ $v->creator?->name ?? '—' }} {{ $v->created_at->diffForHumans() }}@if($v->reviewer) · reviewed by {{ $v->reviewer->name }}@endif @if($v->publisher) · published {{ $v->published_at?->format('j M Y H:i') }}@endif</p>
                        @if($v->change_summary)<p class="mt-1 text-sm">{{ $v->change_summary }}</p>@endif
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="badge {{ $v->status === 'published' ? 'badge-verified' : ($v->status === 'in_review' ? 'badge-estimate' : 'badge-neutral') }}">{{ str_replace('_', ' ', $v->status) }}</span>
                        <x-ui.verified :at="$v->last_verified_at" :source="$v->source_url" />
                    </div>
                </div>
                <div class="card-pad space-y-4">
                    @if($v->review_notes)<x-ui.alert type="neutral" title="Review notes">{{ $v->review_notes }}</x-ui.alert>@endif
                    <div class="flex flex-wrap gap-2">
                        @if($v->isEditable() && $admin->hasPermission('rules.edit'))
                            <a href="{{ route('admin.rules.versions.edit', $v) }}" class="btn btn-secondary btn-sm"><x-icon name="edit" class="size-4" />Edit draft</a>
                            <form method="POST" action="{{ route('admin.rules.versions.submit', $v) }}">@csrf<button class="btn btn-primary btn-sm">Submit for review</button></form>
                        @endif
                        @if($v->status === 'in_review' && $admin->hasPermission('rules.publish'))
                            <form method="POST" action="{{ route('admin.rules.versions.publish', $v) }}" data-confirm="Publish version {{ $v->version }}? It will replace the live version in all comparisons." data-confirm-label="Publish">@csrf<button class="btn btn-primary btn-sm"><x-icon name="check" class="size-4" />Approve and publish</button></form>
                            <form method="POST" action="{{ route('admin.rules.versions.reject', $v) }}" class="flex gap-2">@csrf<input name="review_notes" class="input min-h-8 py-1 text-sm" placeholder="Reason for rejection" required aria-label="Reason for rejection"><button class="btn btn-danger-outline btn-sm">Reject</button></form>
                        @endif
                        @if($v->status === 'published' && $admin->hasPermission('rules.publish'))
                            <form method="POST" action="{{ route('admin.rules.versions.disable', $v) }}" class="flex gap-2" data-confirm="Disable this rule? Comparisons will stop using it immediately." data-confirm-label="Disable">@csrf<input name="reason" class="input min-h-8 py-1 text-sm" placeholder="Reason" required aria-label="Reason for disabling"><button class="btn btn-danger-outline btn-sm">Disable</button></form>
                        @endif
                        @if(in_array($v->status, ['superseded', 'disabled']) && $admin->hasPermission('rules.publish'))
                            <form method="POST" action="{{ route('admin.rules.versions.rollback', $v) }}" data-confirm="Restore version {{ $v->version }} as the live version?" data-confirm-label="Restore">@csrf<button class="btn btn-secondary btn-sm"><x-icon name="refresh" class="size-4" />Restore this version</button></form>
                        @endif
                        @if(! $v->isEditable() && $admin->hasPermission('rules.edit'))
                            <form method="POST" action="{{ route('admin.rules.versions.draft', $v) }}">@csrf<button class="btn btn-ghost btn-sm">New draft from this</button></form>
                        @endif
                    </div>
                    <details class="text-sm"><summary class="cursor-pointer font-medium">Test a purchase against this version</summary>
                        <form method="POST" action="{{ route('admin.rules.versions.test', $v) }}" class="mt-3 grid gap-3 sm:grid-cols-5 sm:items-end">
                            @csrf
                            <x-ui.field :name="'amount'" :id="'amt'.$v->id" label="Amount" prefix="₹" value="10000" />
                            <x-ui.field name="spending_category_id" :id="'cat'.$v->id" label="Category" type="select"><option value="">—</option>@foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</x-ui.field>
                            <x-ui.field name="merchant_id" :id="'mer'.$v->id" label="Merchant" type="select"><option value="">—</option>@foreach($merchants as $m)<option value="{{ $m->id }}">{{ $m->name }}</option>@endforeach</x-ui.field>
                            <x-ui.field name="payment_method" :id="'pm'.$v->id" label="Method" type="select">@foreach($methods as $m)<option value="{{ $m }}">{{ \App\Domain\Rewards\PaymentMethod::label($m) }}</option>@endforeach</x-ui.field>
                            <button class="btn btn-secondary">Run test</button>
                        </form>
                    </details>
                </div>
            </article>
        @endforeach
    </div>
</x-layouts.admin>
