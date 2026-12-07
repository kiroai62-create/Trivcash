<x-layouts.app title="Privacy and data">
    <x-ui.page-header title="Settings" />
    @include('app.settings._tabs')
    <div class="space-y-6">
        <form method="POST" action="{{ route('app.settings.privacy.update') }}" class="card card-pad max-w-2xl space-y-4">
            @csrf @method('PUT')
            <h2 class="text-base font-semibold">Optional features</h2>
            <x-ui.checkbox name="ai_assistant" label="I agree to my assistant questions being processed by TrivCash's AI provider" :checked="$prefs['ai_assistant'] ?? false" hint="Questions are scrubbed of emails, phone numbers and card-like numbers first. Text is not stored." />
            <button class="btn btn-secondary">Save</button>
        </form>

        <section class="card card-pad max-w-2xl" aria-labelledby="export-h">
            <h2 id="export-h" class="text-base font-semibold">Download your data</h2>
            <p class="mt-1 text-sm text-muted">A ZIP file with your profile, cards, balances, goals, comparisons, tickets and consents (JSON and CSV). Links expire after {{ config('trivcash.privacy.export_ttl_hours') }} hours.</p>
            <form method="POST" action="{{ route('app.settings.exports.store') }}" class="mt-4">@csrf<button class="btn btn-secondary"><x-icon name="download" class="size-4" />Request export</button></form>
            @if($exports->isNotEmpty())
                <ul class="mt-4 divide-y divide-line text-sm">@foreach($exports as $e)<li class="flex flex-wrap items-center justify-between gap-2 py-2"><span>{{ $e->created_at->format('j M Y, H:i') }}</span><span>@if($e->isDownloadable())<a href="{{ route('app.settings.exports.download', $e) }}" class="font-medium">Download</a> <span class="text-muted">· expires {{ $e->expires_at->diffForHumans() }}</span>@else<span class="badge badge-neutral">{{ ucfirst($e->status) }}</span>@endif</span></li>@endforeach</ul>
            @endif
        </section>

        <section class="card card-pad max-w-2xl border-red-200" aria-labelledby="del-h">
            <h2 id="del-h" class="text-base font-semibold text-red-900">Delete account</h2>
            @if($deletion)
                <x-ui.alert type="danger" class="mt-3">Your account will be permanently deleted on <strong>{{ $deletion->scheduled_for->format('j M Y') }}</strong>.</x-ui.alert>
                <form method="POST" action="{{ route('app.settings.deletion.cancel') }}" class="mt-4">@csrf @method('DELETE')<button class="btn btn-primary">Cancel deletion</button></form>
            @else
                <p class="mt-1 text-sm text-muted">We delete your cards, balances, goals, comparisons, tickets and profile after a {{ $graceDays }}-day grace period. Payment records are kept as required by law, without your name or email. If you have an active subscription, cancel it first.</p>
                <form method="POST" action="{{ route('app.settings.deletion.store') }}" class="mt-4 space-y-4" data-confirm="Schedule your account for permanent deletion?" data-confirm-label="Schedule deletion">
                    @csrf
                    <x-ui.field name="reason" label="Why are you leaving? (optional)" type="textarea" rows="2" maxlength="500" />
                    <div class="form-grid">
                        <x-ui.field name="password" id="del_pw" label="Password" type="password" required autocomplete="current-password" />
                        <x-ui.field name="confirm" label="Type DELETE to confirm" required autocomplete="off" />
                    </div>
                    <button class="btn btn-danger">Delete my account</button>
                </form>
            @endif
        </section>

        <section class="card" aria-labelledby="consent-h">
            <div class="card-header"><h2 id="consent-h" class="card-title">Consent history</h2></div>
            @if($consents->isEmpty())<div class="card-pad text-sm text-muted">No records.</div>@else
            <div class="table-wrap"><table class="table table-compact"><thead><tr><th>Date</th><th>Item</th><th>Choice</th><th>Policy version</th><th>Channel</th></tr></thead><tbody>
            @foreach($consents as $c)<tr><td>{{ $c->created_at->format('j M Y, H:i') }}</td><td>{{ ucfirst(str_replace('_', ' ', $c->consent_key)) }}</td><td>{{ $c->granted ? 'Agreed' : 'Declined / withdrawn' }}</td><td>{{ $c->policy_version }}</td><td>{{ ucfirst($c->channel) }}</td></tr>@endforeach
            </tbody></table></div>@endif
        </section>
    </div>
</x-layouts.app>
