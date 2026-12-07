<x-layouts.public title="Privacy policy" description="How TrivCash collects, uses, stores and deletes personal data.">
<article class="container-narrow py-16">
<x-ui.page-header eyebrow="Legal" title="Privacy policy" :subtitle="'Version '.config('trivcash.privacy.policy_version')" />
<div class="prose-tc">
<p>This policy explains what personal data TrivCash ("we") collects when you use trivcash.com and the TrivCash mobile apps, why, and the choices you have. We process personal data in line with applicable Indian law, including the Digital Personal Data Protection Act, 2023 as its rules come into force.</p>

<h2>What we collect</h2>
<ul>
<li><strong>Account data:</strong> your name, email address, a hashed password, and if you turn it on, a two-step verification secret (stored encrypted).</li>
<li><strong>Wallet data you enter:</strong> which card products you hold (not card numbers), nicknames, reward balances, expiry dates, travel goals, offers you add, and comparisons or travel calculations you run.</li>
<li><strong>Support data:</strong> messages you send us.</li>
<li><strong>Billing data:</strong> if you buy a paid plan, our payment provider processes your payment. We receive the payment status, amount, and a reference. We do not receive or store your card number or CVV.</li>
<li><strong>Technical data:</strong> sign-in sessions (device type, an IP address and last activity), and security logs. Consent records store a keyed hash of your IP address, not the address itself.</li>
</ul>

<h2>What we never collect</h2>
<p>We do not ask for, and you should never give us, your full card number, CVV, card PIN, banking password or OTP. Our forms and support system reject messages that appear to contain them.</p>

<h2>Why we use it</h2>
<ul>
<li>To provide the service you asked for: storing your wallet, running comparisons and calculations, sending reminders you turned on.</li>
<li>To keep your account secure and prevent abuse (for example rate limiting and audit logs).</li>
<li>To answer support requests and process subscriptions.</li>
<li>To send product news, only if you opted in. You can opt out at any time in Settings.</li>
</ul>

<h2>AI assistant</h2>
<p>If the assistant is available and you use it, your question is sent to our AI provider after we remove email addresses, phone numbers and anything that looks like a card number. We send relevant card catalogue information, not your balances or profile. We do not store the text of your questions or the answers; we keep only usage counts and timing.</p>

<h2>Sharing</h2>
<p>We do not sell personal data. We share it only with service providers who help us run TrivCash (hosting, email delivery, payment processing and, if you use it, the AI provider), under contracts that limit their use of it, or where the law requires it. If we connect partner services in future (for example balance sync), we will ask for your explicit consent first.</p>

<h2>Retention</h2>
<ul>
<li>Account and wallet data: until you delete your account.</li>
<li>Saved comparisons: up to {{ config('trivcash.privacy.comparison_retention_days') }} days.</li>
<li>Security audit logs: up to {{ config('trivcash.privacy.audit_log_retention_days') }} days.</li>
<li>Data exports: deleted {{ config('trivcash.privacy.export_ttl_hours') }} hours after they are ready.</li>
<li>Payment records: kept for the period required by tax and accounting law, detached from your profile after account deletion.</li>
</ul>

<h2>Your rights and choices</h2>
<ul>
<li><strong>Access and export:</strong> download your data from Settings → Privacy.</li>
<li><strong>Correction:</strong> edit your profile and wallet at any time.</li>
<li><strong>Deletion:</strong> request deletion from Settings → Privacy. Your account is deleted after a {{ config('trivcash.privacy.deletion_grace_days') }}-day grace period, during which you can cancel.</li>
<li><strong>Withdraw consent:</strong> turn off optional features such as marketing email or the assistant in Settings.</li>
<li><strong>Grievances:</strong> contact us at <a href="mailto:{{ config('trivcash.support.email') }}">{{ config('trivcash.support.email') }}</a>. You may also have the right to complain to the Data Protection Board of India.</li>
</ul>

<h2>Security</h2>
<p>We use encrypted connections, hashed passwords, encrypted storage for sensitive secrets, strict access controls and logging. No system is perfectly secure; if a breach affects your data we will notify you and the relevant authorities as the law requires.</p>

<h2>Children</h2>
<p>TrivCash is for adults who hold credit cards. We do not knowingly collect data from anyone under 18.</p>

<h2>Changes</h2>
<p>If we change this policy in a material way we will tell you in the app or by email before the change takes effect.</p>
</div>
</article>
</x-layouts.public>
