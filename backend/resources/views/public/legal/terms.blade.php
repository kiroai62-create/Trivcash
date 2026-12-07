<x-layouts.public title="Terms and conditions" description="The terms for using TrivCash.">
<article class="container-narrow py-16">
<x-ui.page-header eyebrow="Legal" title="Terms and conditions" :subtitle="'Version '.config('trivcash.privacy.terms_version')" />
<div class="prose-tc">
<h2>1. The service</h2>
<p>TrivCash provides information tools for understanding credit card rewards, offers and travel redemptions. Results are estimates based on card terms we have recorded and information you enter. We are not a bank, card issuer, lender, payment aggregator, insurer or investment adviser.</p>
<h2>2. Your account</h2>
<p>You must be at least 18 and give accurate information. Keep your password and two-step verification secure. Never enter card numbers, CVVs, OTPs, PINs or banking passwords anywhere in TrivCash.</p>
<h2>3. Accuracy</h2>
<p>Issuers and programmes change their terms, sometimes without notice. We show sources and verification dates so you can check. You are responsible for confirming terms with the issuer or programme before you rely on a result, transfer points or make a purchase. Points transfers are usually irreversible.</p>
<h2>4. Acceptable use</h2>
<p>Do not misuse the service: no automated scraping, attempts to access other users' data, interference with security, or unlawful use.</p>
<h2>5. Paid plans</h2>
<p>Prices, applicable taxes and renewal terms are shown before you pay. Paid plans renew automatically until cancelled. You can cancel at any time; access continues until the end of the paid period. Refund requests can be submitted from Plan &amp; billing and are handled according to applicable law and the circumstances of the request. Purchases made through an app store are also subject to that store's terms.</p>
<h2>6. Sponsored and affiliate content</h2>
<p>Some listings may be sponsored or include affiliate links. They are labelled and do not affect how results are ranked. See the <a href="{{ route('affiliate-disclosure') }}">affiliate disclosure</a>.</p>
<h2>7. Liability</h2>
<p>To the extent permitted by law, TrivCash is not liable for losses arising from reliance on estimates, from changes in third-party terms, or from decisions you make about spending, credit or transfers. Nothing in these terms excludes liability that cannot be excluded by law.</p>
<h2>8. Ending your account</h2>
<p>You can delete your account at any time from Settings. We may suspend accounts that break these terms or put other users at risk.</p>
<h2>9. Governing law</h2>
<p>These terms are governed by the laws of India.</p>
<h2>10. Contact</h2>
<p><a href="mailto:{{ config('trivcash.support.email') }}">{{ config('trivcash.support.email') }}</a></p>
</div>
</article>
</x-layouts.public>
