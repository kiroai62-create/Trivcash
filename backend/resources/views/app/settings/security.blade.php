<x-layouts.app title="Security">
    <x-ui.page-header title="Settings" />
    @include('app.settings._tabs')
    <div class="space-y-6">
        <section class="card card-pad max-w-2xl" aria-labelledby="pw-h">
            <h2 id="pw-h" class="text-base font-semibold">Change password</h2>
            <form method="POST" action="{{ route('app.settings.password') }}" class="mt-4 space-y-4">
                @csrf @method('PUT')
                <x-ui.field name="current_password" label="Current password" type="password" autocomplete="current-password" required />
                <x-ui.field name="password" label="New password" type="password" autocomplete="new-password" required hint="At least 10 characters with upper and lower case letters and a number." />
                <x-ui.field name="password_confirmation" label="Confirm new password" type="password" autocomplete="new-password" required />
                <button class="btn btn-primary">Change password</button>
                <p class="hint">Changing your password signs you out everywhere else, including the mobile app.</p>
            </form>
        </section>

        <section id="mfa" class="card card-pad max-w-2xl" aria-labelledby="mfa-h">
            <h2 id="mfa-h" class="text-base font-semibold">Two-step verification</h2>
            @if($recoveryCodes)
                <x-ui.alert type="warning" title="Save these recovery codes now" class="mt-4">Each code works once if you lose your phone. They will not be shown again.
                    <pre id="recovery-codes" class="mt-3 rounded-lg bg-white p-3 font-mono text-sm">{{ implode("\n", $recoveryCodes) }}</pre>
                    <button type="button" class="btn btn-secondary btn-sm mt-2" data-copy="#recovery-codes">Copy codes</button>
                </x-ui.alert>
            @endif
            @if($user->hasMfaEnabled())
                <p class="mt-2 text-sm"><x-ui.badge type="verified">On since {{ $user->mfa_enabled_at->format('j M Y') }}</x-ui.badge></p>
                <form method="POST" action="{{ route('app.settings.mfa.disable') }}" class="mt-4 grid gap-4 sm:grid-cols-2">
                    @csrf @method('DELETE')
                    <x-ui.field name="password" id="mfa_off_pw" label="Password" type="password" required autocomplete="current-password" />
                    <x-ui.field name="code" id="mfa_off_code" label="Current code" inputmode="numeric" required autocomplete="one-time-code" />
                    <div><button class="btn btn-danger-outline">Turn off</button></div>
                </form>
            @elseif($pendingQr)
                <p class="mt-2 text-sm text-muted">Scan this QR code with an authenticator app, then enter the 6-digit code.</p>
                <div class="mt-4 flex flex-col gap-5 sm:flex-row sm:items-start">
                    <div class="w-48 shrink-0 rounded-lg border border-line bg-white p-2" role="img" aria-label="QR code for authenticator setup">{!! $pendingQr !!}</div>
                    <div class="space-y-3">
                        <p class="text-sm">Can't scan? Enter this key: <code class="break-all rounded bg-canvas px-1.5 py-0.5 font-mono text-[13px]">{{ chunk_split($pendingSecret, 4, ' ') }}</code></p>
                        <form method="POST" action="{{ route('app.settings.mfa.confirm') }}" class="space-y-3">@csrf
                            <x-ui.field name="code" label="6-digit code" inputmode="numeric" autocomplete="one-time-code" required />
                            <button class="btn btn-primary">Confirm and turn on</button>
                        </form>
                    </div>
                </div>
            @else
                <p class="mt-2 text-sm text-muted">Add a second step at sign-in using an authenticator app.</p>
                <form method="POST" action="{{ route('app.settings.mfa.start') }}" class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end">@csrf
                    <div class="flex-1"><x-ui.field name="password" id="mfa_on_pw" label="Confirm your password" type="password" required autocomplete="current-password" /></div>
                    <button class="btn btn-secondary">Set up</button>
                </form>
            @endif
        </section>

        <section class="card" aria-labelledby="sess-h">
            <div class="card-header"><div><h2 id="sess-h" class="card-title">Where you're signed in</h2><p class="card-subtitle">Web sessions and mobile devices.</p></div></div>
            <ul class="divide-y divide-line">
                @foreach($sessions as $s)<li class="flex flex-wrap items-center justify-between gap-2 px-6 py-3 text-sm"><span><x-icon name="globe" class="mr-1 inline size-4 align-[-3px] text-muted" />{{ $s['agent'] }} @if($s['ip'])<span class="text-muted">· {{ $s['ip'] }}</span>@endif</span><span class="text-muted">@if($s['current'])<x-ui.badge type="brand">This browser</x-ui.badge>@else Active {{ $s['last_active']->diffForHumans() }} @endif</span></li>@endforeach
                @foreach($tokens as $t)<li class="flex flex-wrap items-center justify-between gap-2 px-6 py-3 text-sm"><span><x-icon name="card" class="mr-1 inline size-4 align-[-3px] text-muted" />{{ $t->name }} <span class="text-muted">· mobile app · last used {{ $t->last_used_at?->diffForHumans() ?? 'never' }}</span></span>
                    <form method="POST" action="{{ route('app.settings.tokens.revoke', $t->id) }}" data-confirm="Sign this device out?">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm">Sign out</button></form></li>@endforeach
            </ul>
            <form method="POST" action="{{ route('app.settings.sessions.logout-others') }}" class="card-pad flex flex-col gap-3 border-t border-line sm:flex-row sm:items-end">
                @csrf
                <div class="flex-1"><x-ui.field name="password" id="logout_all_pw" label="Password" type="password" required autocomplete="current-password" /></div>
                <button class="btn btn-danger-outline">Sign out everywhere else</button>
            </form>
        </section>
    </div>
</x-layouts.app>
