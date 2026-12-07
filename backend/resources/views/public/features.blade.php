<x-layouts.public title="Features" description="Card wallet, best-card comparisons, points and miles tracking, cash versus points travel planner, offers and a grounded rewards assistant.">
    <div class="container-page py-16">
        <x-ui.page-header eyebrow="Features" title="Everything TrivCash does today" subtitle="Each feature uses the same rules engine on the web and in the mobile app, so you get the same answer everywhere." />
        <div class="mt-4 space-y-6">
            @foreach([
                ['card', 'Card wallet', ['Add cards by issuer and product. No card number needed.', 'See joining fee, annual fee, forex markup, reward rules and lounge access where we have verified data.', 'Each rule shows its source and the date we last verified it.']],
                ['scale', 'Best card for a purchase', ['Compares only the cards in your wallet.', 'Checks category and merchant rules, exclusions, minimum spend, payment method and caps.', 'Applies current offers and checks whether they combine with card rewards.', 'Says "tentative" or "cannot determine" when the data is not good enough.']],
                ['wallet', 'Points and miles', ['Separate balances for card points, airline miles and hotel points. Never added together as if they were the same.', 'Balance history and optional expiry reminders.', 'Every balance is labelled: entered by you, connected, estimated or stale.']],
                ['plane', 'Travel planner', ['Enter the cash fare and the points price for the same booking.', 'See taxes and fees, transfer ratio, minimums, fees, estimated transfer time and your shortfall.', 'Implied value per point, the points\' alternative value and rewards forgone are shown separately.', 'Live fares and award availability are not connected yet; you enter what you see on the airline or hotel site.']],
                ['target', 'Travel goals', ['Track progress towards a points target in one programme.', 'Counts balances you can transfer at today\'s ratios and lists anything missing.']],
                ['tag', 'Offers and gift cards', ['Offers with dates, minimum spend, maximum benefit, eligible cards and networks.', 'Gift card listings show where they work, restrictions, validity and refund rules. Purchase is not available until a licensed provider is connected.']],
                ['sparkles', 'Rewards assistant', ['Answers questions using TrivCash\'s verified card records and cites them.', 'Does not see your balances. Unavailable until an AI provider is configured.']],
                ['lifebuoy', 'Support', ['In-app tickets with categories and status. Payment issues are prioritised.', config('trivcash.support.response_time_text')]],
            ] as [$icon, $title, $points])
                <section class="card card-pad grid gap-6 md:grid-cols-[14rem_1fr]">
                    <div class="flex items-start gap-3">
                        <span class="feature-icon shrink-0"><x-icon :name="$icon" /></span>
                        <h2 class="pt-1.5 text-lg font-semibold">{{ $title }}</h2>
                    </div>
                    <ul class="space-y-2 text-[15px] text-ink-800">
                        @foreach($points as $p)<li class="flex gap-2"><x-icon name="check" class="mt-1 size-4 shrink-0 text-brand-600" />{{ $p }}</li>@endforeach
                    </ul>
                </section>
            @endforeach
        </div>
    </div>
</x-layouts.public>
