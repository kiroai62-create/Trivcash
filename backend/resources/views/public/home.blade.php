<x-layouts.public>
    <section class="hero-bg border-b border-line">
        <div class="container-page grid items-center gap-12 py-16 lg:grid-cols-[1.1fr_0.9fr] lg:py-24">
            <div>
                <p class="eyebrow">Credit card rewards, explained</p>
                <h1 class="mt-3 text-4xl font-semibold leading-[1.1] sm:text-5xl">Know which card to use, and what your points are really worth.</h1>
                <p class="lead mt-5 max-w-xl">TrivCash compares the cards you already hold for a purchase, tracks your points and miles, and works out whether a flight or hotel is better paid in cash or points. Every result shows the rules, sources and assumptions behind it.</p>
                <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                    <a href="{{ route('register') }}" class="btn btn-primary btn-lg">Create a free account<x-icon name="arrow-right" class="size-4" /></a>
                    <a href="{{ route('calculator') }}" class="btn btn-secondary btn-lg">Try the calculator</a>
                </div>
                <ul class="mt-8 grid gap-2 text-sm text-ink-700 sm:grid-cols-2">
                    @foreach(['No card number, CVV or OTP needed', 'Sources and verification dates on every rule', 'Estimates are labelled as estimates', 'Sponsored listings are always labelled'] as $point)
                        <li class="flex items-start gap-2"><x-icon name="check-circle" class="mt-0.5 size-4 shrink-0 text-brand-600" />{{ $point }}</li>
                    @endforeach
                </ul>
            </div>
            {{-- Illustrative explanation of the result format. Not real data. --}}
            <figure class="card overflow-hidden" aria-labelledby="example-caption">
                <div class="card-header">
                    <div>
                        <p class="card-title">How a TrivCash result reads</p>
                        <p class="card-subtitle" id="example-caption">Illustration of the layout. Values appear only when your cards have verified rules.</p>
                    </div>
                </div>
                <div class="card-pad space-y-4 text-sm">
                    <div class="flex items-center justify-between gap-3">
                        <div><p class="font-semibold">Your card</p><p class="text-muted">Issuer · Network · Programme</p></div>
                        <div class="text-right"><p class="text-lg font-semibold">₹ estimate</p><p class="text-xs text-muted">effective rate</p></div>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <x-ui.badge type="verified">Verified rule</x-ui.badge>
                        <x-ui.badge type="estimate">Points value is an estimate</x-ui.badge>
                        <x-ui.badge type="stale">Cap usage unknown</x-ui.badge>
                    </div>
                    <div class="rounded-lg bg-canvas p-3">
                        <div class="line-item"><span>Base earn rule</span><span class="text-muted">points per spend block</span></div>
                        <div class="line-item"><span>Merchant offer</span><span class="text-muted">if eligible</span></div>
                        <div class="line-item"><span>Fees</span><span class="text-muted">e.g. forex markup</span></div>
                    </div>
                    <p class="text-[13px] text-muted">Every result lists missing data, warnings and the official source for each rule.</p>
                </div>
            </figure>
        </div>
    </section>

    <section class="container-page py-20" aria-labelledby="what-heading">
        <div class="max-w-2xl">
            <p class="eyebrow">What TrivCash does</p>
            <h2 id="what-heading" class="mt-2 text-3xl font-semibold">One place to make sense of cards, points and travel</h2>
        </div>
        <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach([
                ['scale', 'Best card for a purchase', 'Enter the amount, merchant and payment method. TrivCash checks each card\'s earn rules, exclusions, caps and current offers, and shows the calculation.'],
                ['wallet', 'Points and miles wallet', 'Keep card points, airline miles and hotel points in one list, separated by programme. Add expiry dates and get a reminder before they lapse.'],
                ['plane', 'Cash or points for travel', 'Compare the cash fare with the points price plus taxes and transfer fees. See the implied value per point and how many points you are short.'],
                ['target', 'Travel goals', 'Set a target in an airline or hotel programme and see progress from balances you can transfer, using today\'s transfer ratios.'],
                ['tag', 'Offers with the fine print', 'Bank, merchant and travel offers with dates, minimum spend, caps, card restrictions and a link to the official terms.'],
                ['sparkles', 'Rewards assistant', 'Ask about card terms or redemption steps. Answers draw on TrivCash\'s verified records and say when they don\'t know.'],
            ] as [$icon, $title, $body])
                <div class="card card-pad">
                    <span class="feature-icon"><x-icon :name="$icon" /></span>
                    <h3 class="mt-4 text-base font-semibold">{{ $title }}</h3>
                    <p class="mt-2 text-sm leading-6 text-muted">{{ $body }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <section class="border-y border-line bg-white" aria-labelledby="trust-heading">
        <div class="container-page grid gap-12 py-20 lg:grid-cols-2">
            <div>
                <p class="eyebrow">Built on transparency</p>
                <h2 id="trust-heading" class="mt-2 text-3xl font-semibold">We would rather say "we don't know" than guess</h2>
                <p class="lead mt-4">Card terms change often. TrivCash only uses rules that our team has checked against the issuer's published terms, and tells you how recently each one was verified.</p>
                <a href="{{ route('how-it-works') }}" class="btn btn-secondary mt-6">How the comparison works<x-icon name="arrow-right" class="size-4" /></a>
            </div>
            <dl class="grid gap-4 sm:grid-cols-2">
                @foreach([
                    ['verified', 'Verified', 'Checked against the issuer\'s official terms on the date shown.'],
                    ['estimate', 'Estimate', 'Calculated from verified rules plus an assumption, such as the value of a point.'],
                    ['stale', 'May be outdated', 'Not re-checked recently. Results using it are marked tentative.'],
                    ['manual', 'Entered by you', 'A balance or offer you typed in. It is not bank-verified.'],
                    ['unavailable', 'Not connected', 'Live data such as fares or award seats is not connected. Nothing is invented.'],
                    ['sponsored', 'Sponsored', 'A paid placement. It never changes the ranking of results.'],
                ] as [$type, $label, $text])
                    <div class="rounded-xl border border-line p-4">
                        <dt><x-ui.badge :type="$type">{{ $label }}</x-ui.badge></dt>
                        <dd class="mt-2 text-sm text-muted">{{ $text }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    <section class="container-page py-20" aria-labelledby="privacy-heading">
        <div class="grid gap-10 lg:grid-cols-3">
            <div class="lg:col-span-1">
                <p class="eyebrow">Your data</p>
                <h2 id="privacy-heading" class="mt-2 text-3xl font-semibold">Private by design</h2>
            </div>
            <div class="grid gap-5 sm:grid-cols-2 lg:col-span-2">
                @foreach([
                    ['lock', 'No sensitive card data', 'TrivCash never asks for or stores your full card number, CVV, PIN, OTP or banking password.'],
                    ['shield', 'Only you see your wallet', 'Your cards, balances, goals and comparisons are tied to your account and checked on every request.'],
                    ['download', 'Export any time', 'Download a copy of your data from Settings.'],
                    ['trash', 'Delete your account', 'Request deletion from Settings. Your data is permanently removed after a short grace period.'],
                ] as [$icon, $title, $body])
                    <div class="flex gap-4">
                        <span class="feature-icon shrink-0"><x-icon :name="$icon" /></span>
                        <div><h3 class="font-semibold">{{ $title }}</h3><p class="mt-1 text-sm text-muted">{{ $body }}</p></div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="container-page" aria-labelledby="cta-heading">
        <div class="rounded-3xl bg-ink-900 px-6 py-14 text-center text-white sm:px-12">
            <h2 id="cta-heading" class="text-3xl font-semibold text-white">Start with the cards you already have</h2>
            <p class="mx-auto mt-3 max-w-xl text-white/75">Free to start. No card number required. Upgrade only if you need more.</p>
            <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                <a href="{{ route('register') }}" class="btn btn-lg bg-white text-ink-900 hover:bg-white/90">Create a free account</a>
                <a href="{{ route('pricing') }}" class="btn btn-lg border border-white/30 text-white hover:bg-white/10">See plans</a>
            </div>
        </div>
    </section>
</x-layouts.public>
