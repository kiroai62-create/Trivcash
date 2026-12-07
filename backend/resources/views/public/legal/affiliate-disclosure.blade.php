<x-layouts.public title="Affiliate disclosure" description="How TrivCash handles sponsored listings and affiliate relationships.">
<article class="container-narrow py-16">
<x-ui.page-header eyebrow="Legal" title="Affiliate and sponsorship disclosure" />
<div class="prose-tc">
<p>TrivCash may earn money from some card issuers, merchants or partners, for example when you apply for a card through a link on TrivCash, or for a sponsored placement.</p>
<ul>
<li>Every sponsored placement or affiliate link is labelled where it appears.</li>
<li>Payments from partners <strong>never</strong> affect the order of results in comparisons, the calculator or card discovery. Results are ranked by estimated benefit, or by name or fee when browsing.</li>
<li>Partner relationships do not change the data we show. Rules come from official published terms and are reviewed by our team.</li>
@php $partners = \App\Models\AffiliatePartner::where('is_active', true)->orderBy('name')->get(); @endphp
<li>@if($partners->isEmpty())At the time of the last update we have no active affiliate or sponsorship relationships.@else Current partners: {{ $partners->pluck('name')->implode(', ') }}.@endif</li>
</ul>
</div>
</article>
</x-layouts.public>
