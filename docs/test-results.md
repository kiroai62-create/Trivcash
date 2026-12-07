# Test results and QA coverage

Recorded on 7 December 2026. Re-run with `php artisan test` (backend) and `flutter test` (mobile); CI runs both on every push to `main` (`.github/workflows/ci.yml`).

## Automated tests

| Suite | Where run | Result |
|---|---|---|
| Laravel unit + feature, SQLite | sandbox (PHP 8.4.27) and GitHub Actions | **122 passed, 0 failed, 0 skipped** (666 assertions) |
| Laravel unit + feature, PostgreSQL 17 | GitHub Actions | **122 passed, 0 failed, 0 skipped** |
| Migrate → rollback → migrate → seed, PostgreSQL 17 | GitHub Actions | passed |
| Pint code style | sandbox + CI | passed |
| `composer audit`, `npm audit --omit=dev --audit-level=high` | GitHub Actions | passed (no reported advisories at run time) |
| Flutter `dart format` check | GitHub Actions | passed (formatting applied by CI toolchain) |
| `flutter analyze` | GitHub Actions | 0 errors, 0 warnings (style infos fixed in the final commit; re-check CI) |
| `flutter test` | GitHub Actions | **19 passed, 0 failed** |
| `flutter build apk --debug` | GitHub Actions (Linux) | built |
| iOS build | not run | requires macOS + Xcode |

The Flutter SDK is not available in the development sandbox, so all Flutter verification happened in CI.

### What the Laravel tests cover

- **Rewards engine (unit, 30 tests):** base/category/merchant precedence, stacking with base, category/merchant/payment-method exclusions, unscoped exclusion ignored, minimum transaction, known and unknown cap usage, per-transaction caps, instant discounts with max benefit, expired/unverified/network/min-spend offer rejection, non-stackable offers, offers not stackable with rewards, unknown stacking, user-entered offers, stale and too-stale rules, expired rules, unknown point value, forex markup and unknown markup, close calls, conservative rounding, invalid input, unknown category, deterministic ordering.
- **Travel (unit):** transfer ratio/minimum/multiple maths including non-integer ratios, cash vs points, transfer fee and shortfall, unknown fee, taxes above cash, invalid input, goal progress with transfers/missing/stale data, money parsing and Indian formatting, decimal rounding.
- **Security helpers (unit):** card number/CVV/OTP/password detection, audit redaction, CSV formula-injection neutralisation.
- **Public site:** all 18 public pages render; security headers and CSP (no `unsafe-inline`/`unsafe-eval`); 404s; draft cards hidden; robots/sitemap; public calculator stores nothing; contact form rejects card numbers and handles the honeypot; sponsored placements labelled without changing order.
- **Auth:** registration with consent records and verification email, validation, unverified users blocked, verification link for another user rejected, login/logout, identical errors for unknown email and wrong password, login rate limit (429 + Retry-After), suspended users, password reset without enumeration and token single use, reset revokes API tokens, MFA login, MFA enrolment with encrypted secret, password change revokes other devices.
- **IDOR / authorization:** user B gets 404 for user A's cards, balances, comparisons, travel calculations, goals, tickets, exports and user offers via web URLs, form submissions and API; cross-user card/balance references rejected in compare, rewards and goals; listings show only own records; owner can download export; expired export 404; guessed and non-numeric IDs 404; guests redirected / 401.
- **Admin:** guests and customers blocked; forced MFA enrolment; MFA challenge each login; disabled admin and bad credentials; role permissions (support agent, content editor); re-authentication for sensitive actions; plan cannot be opened for sale without price/GST; integrations page never shows secrets and refuses enabling unimplemented integrations; admin user view hides wallet details and is audit-logged; suspension revokes tokens; every admin page and every registry resource renders.
- **Rule workflow (E2E):** draft → test calculation → submit → unpublished rule not used → author cannot self-publish → reviewer publishes → comparisons use it → new version → rollback → disable; submit requires source and fresh verification; database enforces one published version per rule.
- **Billing:** checkout unavailable without configuration (no subscription or payment created); checkout redirects to provider-hosted page with renewal-terms consent (HTTP faked); invalid webhook signature rejected; activation/charge/cancel webhooks; duplicate events acknowledged; payment recorded once across retries; entitlement limits enforced on web and API; refund requests only for own captured payments.
- **Privacy and jobs:** export ZIP on private disk with formula-safe CSV and no password data; deletion request validation, cancel, purge (payments kept and detached); offer expiry, reminders sent once, expiry reminders created from balances; users cannot set `balance_source=connected`.
- **API journey (E2E):** register (validation envelope), unverified restrictions, catalogue, card add (rejects card-number nickname), balance, comparison, travel calculation, goal, escalated payment ticket, dashboard, subscription read-only, status flags, logout revokes token; MFA-required login; logout-all and expired tokens; no stack traces in errors; API rate limiting; bounded pagination.
- **Assistant:** unavailable (503) when not configured; grounded answer with sources; email, phone and the user's own email not sent to the provider; HTML stripped; sensitive questions refused without calling the provider.
- **Customer web E2E:** add cards, enter points, compare (expected ₹150 benefit with cap warning), travel with transfer, goal progress, support ticket with CVV/OTP rejection and internal notes hidden; all 24 app pages render; gift card terms shown with purchase unavailable.

### What the Flutter tests cover

Money formatting/parsing; API client token header, validation field errors, 401 → session expiry, 429/503 messages; model tolerance; login screen when signed out; form validation; server error display; MFA code prompt; successful login → dashboard → sign out; unverified → verify screen; expired token → sign-in; dashboard error with retry; navigation rail at 1024×768; bottom navigation with 2× text at 320×640 without layout exceptions; comparison result rendering (completeness, estimates, missing data, unvalued card); badge semantics label.

Not covered by Flutter tests: wallet add/edit flows, travel and goal forms, offers, support and privacy screens beyond compile and analyzer checks.

## Visual QA (web)

Real rendering in headless Chromium (Playwright, chromium-headless-shell build 1232) against the app served locally with the demo catalogue. 29 screenshots were captured and reviewed; each page was also checked programmatically for horizontal overflow and console errors.

| Viewport | Pages |
|---|---|
| 360×740 / 360×780 | login, comparison result, privacy settings |
| 375×740–812 | home, dashboard, card detail |
| 390 wide | pricing, travel form, rewards, admin freshness, 404 |
| 768 / 820 | card detail (public), compare form, new ticket |
| 1280 | calculator with result, comparison, travel result, goal, security, billing, admin card form, integrations, support |
| 1440 | home, card discovery, dashboard, offers, admin dashboard, admin rule |

Issues found and fixed during QA:
1. Cached announcements/content pages failed after the first request (Laravel 13 refuses to unserialize cached models) → cache plain arrays.
2. Pages with tables overflowed horizontally on phones because `sr-only` labels escaped the scroll container → `.table-wrap` is now `position: relative`.
3. Calculator form was cramped in its column → single-column fields there; inputs keep values after submission.
4. Duplicate source rows when a rule and offer shared a URL → sources de-duplicated by label + URL.

Final run: no horizontal overflow and no console errors on any captured page.

**Not tested:** real phones and tablets, Safari/WebKit, Firefox, browser zoom levels other than default, Windows high-contrast mode, screen readers (only semantic markup and labels were checked in code and one Flutter semantics test), reduced-motion behaviour beyond CSS review, very large data sets, slow-network behaviour in the browser.

## Not verified against external services

Razorpay (test or live), any AI provider, real email delivery, Google Play / App Store builds and review, Firebase. These are disabled until configured; see [integrations.md](integrations.md).

## Remaining risks

- Catalogue data is fictional; recommendations are only as good as the rules your team enters and reviews.
- Razorpay webhook payload handling follows their documented structure but has only been exercised with recorded test payloads.
- No load testing has been done.
- No independent security review or penetration test has been done.
- Legal pages are drafts that need counsel review.
- Flutter UI has not been run on a physical device or iOS simulator.
