<x-layouts.public title="Travel rewards" description="Understand airline and hotel loyalty programmes, transfer partners and how to compare a cash fare with a points redemption.">
    <div class="container-page py-16">
        <x-ui.page-header eyebrow="Travel rewards" title="Using points and miles for travel" subtitle="Points can be worth more on travel than as statement credit, but not always. TrivCash helps you check before you transfer." />
        <div class="grid gap-6 lg:grid-cols-3">
            @foreach([
                ['Card points', 'Many Indian credit cards earn points in the bank\'s own programme. Some let you transfer them to airline or hotel programmes at a fixed ratio.'],
                ['Airline miles and hotel points', 'Each loyalty programme sets its own price in points for a flight or stay, plus taxes and fees you pay in cash.'],
                ['Transfers', 'Transfers usually have a ratio, a minimum, a fixed multiple and sometimes a fee. They can take days, and are almost always irreversible.'],
            ] as [$t, $b])
                <div class="card card-pad"><h2 class="text-base font-semibold">{{ $t }}</h2><p class="mt-2 text-sm leading-6 text-muted">{{ $b }}</p></div>
            @endforeach
        </div>
        <section class="mt-12 grid gap-8 lg:grid-cols-2">
            <div>
                <h2 class="text-2xl font-semibold">What the planner shows</h2>
                <ul class="mt-4 space-y-2 text-[15px]">
                    @foreach(['Cash you pay for the cash booking', 'Points used and cash you still pay (taxes, fees, transfer fee)', 'Implied value per point, in paise', 'The value of those points if used another way, if you tell us', 'Rewards you would have earned by paying cash', 'Your shortfall in points, after transfer minimums and multiples'] as $p)
                        <li class="flex gap-2"><x-icon name="check" class="mt-1 size-4 shrink-0 text-brand-600" />{{ $p }}</li>
                    @endforeach
                </ul>
            </div>
            <x-ui.alert type="warning" title="Things TrivCash cannot do yet">
                <ul class="list-disc space-y-1 pl-5">
                    <li>Search live fares, hotel rates or award seat availability. Those need licensed data partners that are not connected.</li>
                    <li>Sync your balances automatically. You enter balances yourself, and they are labelled that way.</li>
                    <li>Guarantee savings. A "points look better" result is an estimate based on the numbers you entered.</li>
                </ul>
            </x-ui.alert>
        </section>
        <div class="mt-10"><a href="{{ route('register') }}" class="btn btn-primary btn-lg">Plan a trip with your points</a></div>
    </div>
</x-layouts.public>
