<x-layouts.admin title="Integrations">
    <x-ui.page-header title="Integrations and health" subtitle="Secrets are read from the server environment and never shown here. An integration is only used when it is implemented, configured and enabled." />
    <div class="space-y-4">
        @foreach($integrations as $i)
            @php $badge = ['healthy' => 'verified', 'failing' => 'danger', 'enabled_untested' => 'partial', 'disabled' => 'neutral', 'not_configured' => 'unavailable', 'not_implemented' => 'unavailable'][$i['status']]; @endphp
            <section class="card">
                <div class="card-header">
                    <div><h2 class="card-title">{{ $i['name'] }}</h2><p class="card-subtitle">{{ $i['category'] }}</p></div>
                    <x-ui.badge :type="$badge">{{ ucfirst(str_replace('_', ' ', $i['status'])) }}</x-ui.badge>
                </div>
                <div class="card-pad grid gap-4 text-sm lg:grid-cols-3">
                    <div class="lg:col-span-2 space-y-2">
                        <p><strong>Requires:</strong> {{ $i['requires'] }}</p>
                        <p><strong>Sandbox:</strong> {{ $i['sandbox'] }}</p>
                        <p><strong>Environment:</strong> @foreach($i['env'] as $e)<span class="badge {{ $e['set'] ? 'badge-verified' : 'badge-neutral' }} mr-1 font-mono">{{ $e['name'] }}: {{ $e['set'] ? 'set' : 'not set' }}</span>@endforeach</p>
                        @if($i['last_checked_at'])<p><strong>Last check:</strong> {{ $i['last_checked_at']->diffForHumans() }} @if($i['last_error'])<span class="text-red-800">· {{ $i['last_error'] }}</span>@endif</p>@endif
                    </div>
                    <div class="flex flex-wrap items-start gap-2 lg:justify-end">
                        @if($i['implemented'] && auth('admin')->user()->hasPermission('integrations.manage'))
                            <form method="POST" action="{{ route('admin.integrations.toggle', $i['key']) }}">@csrf<input type="hidden" name="enabled" value="{{ $i['enabled'] ? 0 : 1 }}"><button class="btn {{ $i['enabled'] ? 'btn-danger-outline' : 'btn-secondary' }} btn-sm">{{ $i['enabled'] ? 'Disable' : 'Enable' }}</button></form>
                            <form method="POST" action="{{ route('admin.integrations.check', $i['key']) }}">@csrf<button class="btn btn-ghost btn-sm">Run health check</button></form>
                        @elseif(! $i['implemented'])
                            <span class="text-muted">Interface only. Needs a partner agreement and an implementation.</span>
                        @endif
                    </div>
                </div>
            </section>
        @endforeach
    </div>
</x-layouts.admin>
