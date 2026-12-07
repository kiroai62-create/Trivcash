<x-layouts.public :title="$page->title" :description="$page->meta_description">
    <article class="container-narrow py-16">
        <x-ui.page-header :title="$page->title" :subtitle="'Last updated '.$page->updated_at->format('j F Y')" />
        <div class="prose-tc">{!! $html !!}</div>
    </article>
</x-layouts.public>
