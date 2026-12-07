<x-layouts.public title="How it works" description="How TrivCash estimates card rewards: verified rules, conservative rounding, caps, exclusions and offers, with every assumption shown.">
    <div class="container-narrow py-16">
        <x-ui.page-header eyebrow="How it works" title="How TrivCash works out a recommendation" />
        <ol class="space-y-6">
            @foreach([
                ['Our team records card rules from official sources', 'Each earn rate, exclusion, cap and offer is entered from the issuer\'s published terms with a link to the source. A second reviewer must approve a rule before it is used. Rules are versioned, so a bad change can be rolled back.'],
                ['Rules have a shelf life', 'Every rule carries a verification date. After '.config('trivcash.rules.stale_warning_days').' days we warn that it may be out of date. After '.config('trivcash.rules.stale_block_days').' days we stop using it.'],
                ['You describe the purchase', 'Amount, category or merchant, how you will pay (online, in store, UPI on credit card, wallet load or EMI) and whether it is in a foreign currency.'],
                ['The engine checks each of your cards', 'It applies exclusions first, then the most specific earn rule (merchant, then category, then base), minimum transaction amounts, payment method restrictions and caps. If you have not told us how much of a monthly cap you have used, we warn that the real figure may be lower.'],
                ['Offers are added only when they really apply', 'We check dates, minimum spend, card, issuer and network restrictions and the payment method. If an offer\'s terms don\'t say whether card rewards also apply, we assume they don\'t.'],
                ['Points are valued cautiously', 'Points are converted to rupees only when we have a reference value for that programme, and the result is labelled as an estimate. Without a reference value we show the points but do not rank the card.'],
                ['You get the full breakdown', 'Eligible and ineligible options, each calculation line, assumptions, missing data, sources and verification dates. If the top two options are very close or data is missing, the result is marked tentative.'],
            ] as $i => [$title, $body])
                <li class="card card-pad flex gap-4">
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-brand-600 text-sm font-bold text-white" aria-hidden="true">{{ $i + 1 }}</span>
                    <div><h2 class="text-base font-semibold">{{ $title }}</h2><p class="mt-1.5 text-[15px] leading-7 text-muted">{{ $body }}</p></div>
                </li>
            @endforeach
        </ol>
        <x-ui.alert type="info" title="Rounding and money" class="mt-8">
            Amounts are calculated in whole paise, never with floating-point numbers. Points are counted per full spend block, as most issuers do. Benefits are rounded down and fees are rounded up, so estimates lean conservative.
        </x-ui.alert>
    </div>
</x-layouts.public>
