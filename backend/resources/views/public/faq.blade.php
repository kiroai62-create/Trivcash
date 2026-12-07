<x-layouts.public title="FAQ" description="Answers to common questions about TrivCash, card rewards, data sources and privacy.">
    <div class="container-narrow py-16">
        <x-ui.page-header eyebrow="Help centre" title="Frequently asked questions" />
        @forelse($faqs as $category => $items)
            <section class="mb-10" aria-labelledby="faq-{{ \Illuminate\Support\Str::slug($category) }}">
                <h2 id="faq-{{ \Illuminate\Support\Str::slug($category) }}" class="mb-3 text-lg font-semibold">{{ $category }}</h2>
                <div class="card divide-y divide-line">
                    @foreach($items as $faq)
                        <details class="group px-5 py-4">
                            <summary class="flex cursor-pointer list-none items-start justify-between gap-4 font-medium">{{ $faq->question }}<x-icon name="chevron-down" class="mt-0.5 size-5 shrink-0 text-muted transition-transform group-open:rotate-180" /></summary>
                            <div class="prose-tc mt-3 text-muted">{!! \Illuminate\Support\Str::markdown($faq->answer, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}</div>
                        </details>
                    @endforeach
                </div>
            </section>
        @empty
            <x-ui.empty icon="list" title="No questions published yet">Contact us and we will help.</x-ui.empty>
        @endforelse
        <div class="card card-pad mt-8 flex flex-col items-start gap-3 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-sm"><strong>Still need help?</strong> <span class="text-muted">{{ config('trivcash.support.response_time_text') }}</span></p>
            <a href="{{ auth()->check() ? route('app.support.create') : route('contact') }}" class="btn btn-secondary">Contact support</a>
        </div>
    </div>
</x-layouts.public>
