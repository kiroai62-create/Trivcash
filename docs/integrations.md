# Integrations

Status of each integration is visible to admins under **Platform → Integrations**. A feature only uses an integration when it is **implemented**, **configured** (environment variables set) and **enabled** by an admin. Enabling is refused when the integration is not configured. Secrets are read from the environment and never stored in the database or shown in the panel.

## Summary

| Integration | Implemented | Live today | What is needed |
|---|---|---|---|
| Subscription payments (Razorpay) | Yes | No | Razorpay merchant account (KYC), Subscriptions enabled, plans created, keys and webhook secret, end-to-end test in test mode |
| AI assistant (OpenAI-compatible) | Yes | No | Provider account, API key, model name, data-processing agreement review |
| Transactional email | Yes (Laravel mail) | No (log mailer locally) | SMTP/API provider, verified domain |
| Push notifications | Interface only | No | Firebase project + APNs key; implement `PushProvider` |
| SMS | Interface only | No | DLT registration (TRAI), provider account; implement `SmsProvider` |
| Flight search | Interface only | No | Commercial agreement (GDS/NDC/OTA API) |
| Hotel search | Interface only | No | Commercial agreement |
| Award availability | Interface only | No | Licensed data source (no scraping) |
| Card/loyalty balance sync | Interface only | No | Approved partner API with consent; never collect user credentials |
| Bill payment | Interface only | No | BBPS-authorised partner, legal review |
| Credit score | Interface only | No | Credit information company partnership, consent design, legal review |
| Insurance | Interface only | No | IRDAI-registered partner, legal review |
| Lending | Interface only | No | RBI-regulated lender, digital lending guideline review |
| Gift card fulfilment | Interface only | No | Authorised issuer/distributor and hosted payment flow |

## Common requirements for every provider

1. **Interface**: `app/Integrations/Contracts/*`, `Payments/PaymentProvider`, `Ai/AiProvider`.
2. **Configuration**: environment variables (listed in `.env.example` and on the admin page).
3. **Sandbox**: use the provider's test mode or a separate low-limit key in staging.
4. **Errors**: map provider failures to `IntegrationUnavailable` with a user-safe message; log only the exception class and HTTP status.
5. **Timeouts**: 5 s connect; 10–20 s total (`services.*.timeout`).
6. **Retries**: only for idempotent calls (reads, cancellations) with backoff; never auto-retry a create-payment call.
7. **Rate limits**: respect provider limits; our own limiters protect the endpoints that call providers.
8. **Freshness**: any data from a provider must carry `fetched_at` and source, and be labelled live/cached in the UI.
9. **Webhooks**: verify signatures on the raw body, store events with unique IDs, process idempotently.
10. **Logging**: no secrets, tokens, request bodies or personal data.
11. **Health**: implement a cheap `healthCheck()`; admins run it from the Integrations page.
12. **Disabled state**: the UI shows "not available" and the API returns 503 `integration_unavailable`. No mock data in production.

## Razorpay subscriptions (implemented)

Flow: user confirms price, GST and renewal terms → server creates a Razorpay Subscription for the plan's `provider_plan_id` → user is redirected to Razorpay's hosted page (TrivCash never sees card data) → Razorpay webhooks update status.

Setup:
1. Create plans in the Razorpay dashboard (test mode first). Copy each plan ID into **Business → Plans → Payment provider plan ID**.
2. Set price, GST rate (confirm with a tax adviser) and tick "Open for purchase" for each paid plan.
3. Set `RAZORPAY_KEY_ID`, `RAZORPAY_KEY_SECRET`, `RAZORPAY_WEBHOOK_SECRET`.
4. In Razorpay, add a webhook to `https://<host>/webhooks/razorpay` with events `subscription.activated`, `subscription.charged`, `subscription.pending`, `subscription.halted`, `subscription.cancelled`, `subscription.completed`, `subscription.paused`, `subscription.resumed`.
5. Admin → Integrations → Payments → Enable, then Run health check.
6. In test mode: subscribe, pay with a Razorpay test card on their page, confirm the subscription becomes active, a payment with a receipt number appears, duplicate webhook deliveries are acknowledged as `duplicate`, and cancellation works.
7. Switch to live keys only after step 6 passes.

What the code does: verifies `X-Razorpay-Signature` (HMAC-SHA256 of the raw body); uses `X-Razorpay-Event-Id` (or a body hash) for de-duplication; records each charge once by Razorpay payment ID; maps statuses (`charged/activated/resumed` → active, `pending/halted/paused` → past_due, `cancelled` → cancelled, `completed` → expired). Tested with recorded payloads in `tests/Feature/BillingTest.php`; **not tested against Razorpay's live or test servers from this environment.** Confirm field names against Razorpay's current webhook documentation during step 6.

Mobile: in-app purchase is not offered. See [mobile.md](mobile.md#subscriptions-and-store-billing).

## AI assistant (implemented)

Set `AI_BASE_URL` (e.g. `https://api.<provider>.com/v1`), `AI_API_KEY`, `AI_MODEL`, then enable in the admin panel and run the health check. The service sends a system prompt that forbids inventing rates, offers, eligibility, availability or balances; only catalogue records (published rules, programmes, transfer routes, FAQs) are sent as context; email addresses, phone numbers and card-like numbers are removed from the question; citations come from the retrieved records. Prompt and answer text are not stored. Review the provider's data retention terms before enabling.

## Adding a new provider

1. Implement the contract in `app/Integrations/<Area>/<Provider>.php`.
2. Add config keys in `config/services.php` and env names in `.env.example` and `config/integrations.php`.
3. Set `implemented => true` and the `config` keys in `IntegrationRegistry::definitions()`.
4. Bind it in `AppServiceProvider::register()` only when configured; keep `UnavailableProvider` as the fallback.
5. Add a health check, tests with `Http::fake()`, and a staging test with the provider's sandbox.
