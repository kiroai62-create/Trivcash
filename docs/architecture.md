# Architecture

## Shape

One Laravel 13 monolith serves four surfaces and one Flutter client:

| Surface | Routes | Auth |
|---|---|---|
| Public website | `routes/web.php` (top section) | none |
| Customer web app | `/app/*` | session guard `web`, verified email |
| Admin panel | `/{ADMIN_PATH}/*` or `ADMIN_DOMAIN` (`routes/admin.php`) | separate guard `admin` + table `admins`, mandatory TOTP MFA, RBAC, re-auth for sensitive actions |
| REST API | `/api/v1/*` (`routes/api.php`) | Sanctum bearer tokens only (no cookie auth on the API) |
| Webhooks | `/webhooks/*` | provider signature on raw body |

No microservices. Background work runs on Laravel queues; periodic work on the Laravel scheduler.

## Why these choices

- **Blade + Vite + Tailwind 4** for all web UI, with a ~3 KB vanilla JS file for progressive enhancement. No Alpine or SPA: the strict CSP forbids inline scripts and `unsafe-eval`, and every page works without JavaScript.
- **PostgreSQL for staging/production.** Exact `numeric`/`bigint` money columns, CHECK constraints (added in migrations when the driver is `pgsql`), partial unique indexes (one published version per rule), and `jsonb`. SQLite is used for local development and the fast test run; CI also runs the full suite on PostgreSQL 17.
- **System font stack.** No third-party font CDN (privacy, CSP, performance).
- **Riverpod 3 + go_router + Dio** in Flutter. Automatic provider retry is disabled so errors are shown with a retry button.

## One engine for every client

Financial logic lives only in `app/Domain` (no Eloquent, no HTTP):

- `Domain/Rewards/ComparisonEngine` — card-for-purchase engine.
- `Domain/Travel/RedemptionCalculator` — cash vs points.
- `Domain/Travel/TransferRuleData` — ratios, minimums, multiples.
- `Domain/Travel/GoalProgressCalculator` — goal progress.
- `Domain/Support/Decimal`, `Money` — bcmath helpers and INR formatting.

`Services/Rewards/ComparisonService` maps models to engine inputs (owner-scoped) and is used by the public calculator, the web app and the API. The web and API controllers share the same validation (`App\CompareController::validateInput`, `App\TravelController::validateInput`, `App\GoalController::validated`). The Flutter app only renders results; it does no financial calculation.

### Engine rules (summary)

1. Use only published, effective rule versions. Rules unverified for more than `TRIVCASH_RULE_STALE_WARNING_DAYS` (90) mark the result partial; beyond `TRIVCASH_RULE_STALE_BLOCK_DAYS` (365) they are ignored.
2. Exclusions first (category / merchant / payment method). An exclusion with no scope is ignored rather than excluding everything.
3. Earn: most specific rule wins (merchant > category > base), unless a category/merchant rule is marked "in addition to base". Points = floor(amount ÷ spend block) × points per block.
4. Caps: per-transaction caps are applied exactly. Period caps use the user's entered usage; if unknown, the result is marked partial with a warning.
5. Point value: only when the programme has an admin-configured reference value; otherwise points are shown but the card is not ranked.
6. Offers: checked for status, dates, verification, card/issuer/network, category/merchant, payment method and minimum spend. Non-stackable offers → best single offer. If an offer's terms don't say whether card rewards also apply, we assume they don't and say so.
7. Fees: forex markup for international purchases (rounded up). Unknown markup → total cannot be computed.
8. Decision: `recommended`, `tentative` (estimates, close call within max(₹1, 0.1%), unvalued cards, or no positive benefit) or `cannot_determine`.
9. Rounding: benefits round down to the paise, fees round up. Sorting is deterministic.

## Data provenance labels

| Label | Meaning | Where set |
|---|---|---|
| Verified (date) | Admin confirmed against official source | `last_verified_at` on rules, products, offers, transfers |
| May be outdated | Verified more than 90 days ago | computed |
| Estimate | Uses an assumption (point value) | engine |
| Entered by you | Balance/offer typed by the user | `balance_source = manual`, `user_offers` |
| Connected | From an approved integration (none exist yet) | `balance_source = connected` (users cannot set it) |
| Not connected / Not available | Integration absent | `IntegrationRegistry` status |
| Demo data | Fictional seed record | `is_demo` |
| Sponsored / Affiliate | Paid placement; never affects order | `card_product_placements`, `offers.is_sponsored` |

## Integrations

`app/Integrations/IntegrationRegistry` lists every integration with status `not_implemented`, `not_configured`, `disabled`, `enabled_untested`, `healthy` or `failing`. A feature is used only when implemented **and** configured (env) **and** enabled by an admin. Interfaces without an approved provider are bound to `UnavailableProvider`, which always throws `IntegrationUnavailable` (rendered as HTTP 503 / an "unavailable" page). Nothing returns sample data. See [integrations.md](integrations.md).

## Background processing

| Task | Schedule | Notes |
|---|---|---|
| `GenerateDataExport` job | queued on request | ZIP of JSON + formula-safe CSV on private `exports` disk |
| Notifications | queued | database + mail (respecting preferences) |
| `expire_offers` | hourly | marks ended offers expired |
| `send_reminders` | daily 09:00 IST | expiry and goal reminders |
| `prune_exports` | hourly | deletes expired export files |
| `purge_deleted_accounts` | daily 02:30 IST | deletes accounts past the grace period |
| `prune_retention` | weekly | audit logs and comparisons past retention |
| `sanctum:prune-expired`, `queue:prune-failed` | daily | housekeeping |
| `scheduler_heartbeat` | 5 min | admin "Background jobs" shows if the scheduler stopped |

## Localisation

English only. Customer-facing strings are in Blade views and Flutter widgets; before adding Hindi/Hinglish, move them to `lang/` files and Flutter ARB files. No partial translations are shipped.
