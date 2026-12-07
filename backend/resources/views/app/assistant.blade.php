<x-layouts.app title="Rewards assistant">
    <x-ui.page-header title="Rewards assistant" subtitle="Ask about card terms, how a reward was calculated, or how to redeem with a programme." />
    @if(! $available)
        <x-ui.empty icon="sparkles" title="The assistant is not available yet">It needs an AI provider to be configured and switched on by our team. Until then, the comparison and travel tools give full calculations with sources.</x-ui.empty>
    @elseif(! $entitled)
        <x-ui.empty icon="lock" title="Not included in your plan" :action="route('app.billing')" action-label="See plans">The assistant is available on plans that include it.</x-ui.empty>
    @else
        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_18rem]">
            <div class="space-y-5">
                <form method="POST" action="{{ route('app.assistant.ask') }}" class="card card-pad space-y-4">
                    @csrf
                    <x-ui.field name="question" label="Your question" type="textarea" rows="3" :value="$question" maxlength="{{ \App\Services\Assistant\AssistantService::MAX_QUESTION_CHARS }}" required placeholder="Does my card earn rewards on wallet loads?" />
                    <button class="btn btn-primary" data-busy-text="Thinking…"><x-icon name="sparkles" class="size-4" />Ask</button>
                </form>
                @if($answer)
                    <section class="card card-pad space-y-4" aria-live="polite" aria-labelledby="answer-h">
                        <h2 id="answer-h" class="text-base font-semibold">Answer</h2>
                        @if($answer['status'] === 'unavailable')
                            <x-ui.alert type="warning">{{ $answer['notice'] }}</x-ui.alert>
                        @elseif($answer['status'] === 'refused')
                            <x-ui.alert type="danger">{{ $answer['answer'] }}</x-ui.alert>
                        @else
                            <div class="whitespace-pre-line text-[15px] leading-7">{{ $answer['answer'] }}</div>
                            <x-ui.alert :type="$answer['status'] === 'answered' ? 'info' : 'warning'">{{ $answer['notice'] }}</x-ui.alert>
                            @if($answer['sources'])
                                <div><h3 class="text-sm font-semibold">Sources used</h3><ol class="mt-2 list-decimal space-y-1 pl-5 text-sm">@foreach($answer['sources'] as $s)<li>{{ $s['label'] }}@if($s['verified_at']) <span class="text-muted">(verified {{ $s['verified_at'] }})</span>@endif @if($s['url'])<a href="{{ $s['url'] }}" target="_blank" rel="noopener noreferrer nofollow" class="ml-1 inline-flex items-center gap-1">link<x-icon name="external" class="size-3" /></a>@endif</li>@endforeach</ol></div>
                            @endif
                        @endif
                    </section>
                @endif
            </div>
            <aside class="card card-pad h-fit text-sm text-muted space-y-2">
                <h2 class="font-semibold text-ink-900">Good to know</h2>
                <p>The assistant only uses TrivCash's verified card records. It cannot see your balances or check live availability.</p>
                <p>Never type card numbers, CVV, OTP or passwords. Questions containing them are blocked.</p>
                <p>We remove email addresses and phone numbers before sending your question to our AI provider, and we don't store the text.</p>
            </aside>
        </div>
    @endif
</x-layouts.app>
