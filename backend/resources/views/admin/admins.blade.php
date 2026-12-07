<x-layouts.admin title="Admins and roles">
    <x-ui.page-header title="Admins and roles" />
    <section class="card">
        <div class="card-header"><h2 class="card-title">Admins</h2></div>
        <ul class="divide-y divide-line">
            @foreach($admins as $a)
                <li class="px-6 py-4">
                    <form method="POST" action="{{ route('admin.admins.update', $a) }}" class="grid gap-3 lg:grid-cols-[14rem_1fr_auto] lg:items-center">@csrf @method('PUT')
                        <div><p class="font-medium">{{ $a->name }}</p><p class="text-xs text-muted break-anywhere">{{ $a->email }} · MFA {{ $a->hasMfa() ? 'on' : 'not set up' }} · last sign-in {{ $a->last_login_at?->diffForHumans() ?? 'never' }}</p></div>
                        <div class="flex flex-wrap gap-3">@foreach($roles as $r)<label class="flex items-center gap-1.5 text-sm"><input type="checkbox" class="checkbox" name="roles[]" value="{{ $r->id }}" @checked($a->roles->contains($r))>{{ $r->name }}</label>@endforeach</div>
                        <div class="flex flex-wrap items-center gap-2">
                            <select name="status" class="input min-h-8 py-1 text-sm" aria-label="Status for {{ $a->name }}"><option value="active" @selected($a->status === 'active')>Active</option><option value="disabled" @selected($a->status === 'disabled')>Disabled</option></select>
                            <label class="flex items-center gap-1.5 text-xs"><input type="checkbox" class="checkbox" name="reset_mfa" value="1">Reset MFA</label>
                            <button class="btn btn-secondary btn-sm">Save</button>
                        </div>
                    </form>
                </li>
            @endforeach
        </ul>
    </section>
    <form method="POST" action="{{ route('admin.admins.store') }}" class="card card-pad mt-6 space-y-4">@csrf
        <h2 class="font-semibold">Add an admin</h2>
        <div class="form-grid">
            <x-ui.field name="name" label="Name" required />
            <x-ui.field name="email" label="Email" type="email" required />
            <x-ui.field name="password" label="Temporary password" type="password" required hint="At least 14 characters with mixed case, numbers and symbols. Share it through a secure channel." autocomplete="new-password" />
        </div>
        <fieldset class="fieldset"><legend class="legend">Roles</legend><div class="flex flex-wrap gap-4">@foreach($roles as $r)<label class="flex items-center gap-2 text-sm"><input type="checkbox" class="checkbox" name="roles[]" value="{{ $r->id }}">{{ $r->name }}</label>@endforeach</div></fieldset>
        <button class="btn btn-primary">Create admin</button>
    </form>
    <section class="card mt-6"><div class="card-header"><h2 class="card-title">Role permissions</h2></div>
        <div class="table-wrap"><table class="table table-compact"><thead><tr><th>Role</th><th>Permissions</th></tr></thead><tbody>
        @foreach($roles as $r)<tr><td class="font-medium">{{ $r->name }}<p class="text-xs text-muted">{{ $r->description }}</p></td><td class="text-xs">{{ $r->key === 'super_admin' ? 'All permissions' : $r->permissions->pluck('key')->implode(', ') }}</td></tr>@endforeach
        </tbody></table></div>
    </section>
</x-layouts.admin>
