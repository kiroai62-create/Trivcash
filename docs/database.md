# Database

Migrations: `backend/database/migrations`. Engine: PostgreSQL (production), SQLite (local/tests). CI runs migrate → rollback → migrate → seed on PostgreSQL 17 on every push.

## Units, precision and rounding

| Kind | Column type | Unit | Rounding |
|---|---|---|---|
| Money | `bigint` (`*_paise`) | INR paise (₹1 = 100) | Benefits floor to paise; fees ceil to paise; tax on plan price rounds half up |
| Rates | `integer` (`*_bps`) | basis points (1% = 100) | entered as percent with 2 dp |
| Points / miles | `bigint` | whole points | earn = floor(amount ÷ block) × points |
| Point reference value | `decimal(12,4)` | paise per point | value = floor(points × value) |
| Implied value per point | computed string | paise, 2 dp | half away from zero |

All non-integer arithmetic goes through `App\Domain\Support\Decimal` (bcmath, scale 10). No floats touch money.

## Entities

**Identity and access**: `users` (MFA secret/recovery codes encrypted at rest, status), `user_profiles` (preferences JSON), `password_reset_tokens`, `sessions`, `personal_access_tokens` (Sanctum, with expiry), `device_tokens` (push; encrypted), `consent_records` (HMAC of IP), `admins`, `roles`, `permissions`, `permission_role`, `admin_role`.

**Catalogue**: `card_networks`, `issuers`, `reward_programmes` (type card/airline/hotel/other, reference value + basis + source + verified date), `spending_categories` (tree), `merchants`, `card_products` (fees, forex markup, status draft/published/discontinued, `last_verified_at`, `is_demo`), `card_product_tags`, `affiliate_partners`, `card_product_placements`.

**Rules**: `reward_rules` (identity per card) and `reward_rule_versions` (all content + workflow: status draft/in_review/published/superseded/disabled/rejected, creator, reviewer, publisher, timestamps, `restored_from_version_id`). A partial unique index `reward_rule_versions_one_published` guarantees one published version per rule (PostgreSQL and SQLite).

**Offers**: `offers` (type bank/merchant/travel/gift_card, benefit, caps, dates, status, stacking, payment methods, terms, source, verified), pivots `card_product_offer`, `issuer_offer`, `card_network_offer`, `offer_spending_category`, `offer_conditions`, `gift_card_details` (usage, restrictions, validity, refund rules; `purchasable` false), `user_offers` (private, unverified).

**Wallet and travel**: `transfer_rules` (ratio, minimum, multiple, fee nullable = unknown, time, irreversible, period limit, status, source), `user_cards`, `loyalty_accounts` (balance, `balance_source` manual/connected/estimated, as-of date, expiry), `points_balance_entries` (history), `purchase_comparisons` (input + full engine output JSON + engine version), `travel_calculations`, `travel_goals`, `travel_goal_loyalty_account`, `user_reminders`.

**Billing**: `plans` (price nullable until approved, GST bps, purchasable flag), `plan_entitlements`, `subscriptions`, `payments` (unique provider payment ID and idempotency key; `user_id` set null on account deletion), `refund_requests`, `webhook_events` (unique provider + event ID).

**Support and content**: `support_tickets`, `support_messages` (`is_internal` admin notes), `contact_messages`, `notifications`, `announcements`, `content_pages`, `faqs`.

**Privacy and operations**: `data_export_requests`, `account_deletion_requests`, `audit_logs`, `feature_flags`, `integration_settings` (no secrets), `source_verifications`, `job_heartbeats`, `assistant_usage` (metadata only), Laravel `cache`, `jobs`, `failed_jobs`, `job_batches`.

## Delete behaviour

- Deleting a user cascades to all of their data, except `payments` (`nullOnDelete`) which are kept for statutory accounting without the link to the person.
- Catalogue records referenced by users are protected (`restrictOnDelete` on `card_products` from `user_cards`, `reward_programmes` from `loyalty_accounts`). Admins disable or discontinue instead; the admin UI reports "in use".
- Admin references in audit fields use `nullOnDelete` so history survives admin removal.

## Indexes

Owner-scoped lookups (`user_id, created_at` / `user_id, status`), workflow queues (`status, last_verified_at`), offer liveness (`status, ends_at`), reminders (`remind_on, sent_at`), audit search (`actor_type, actor_id, created_at`, `action, created_at`, `subject_type, subject_id`), unique business keys (slugs, ticket references, provider IDs).

## Migrations and rollback

```bash
php artisan migrate --force             # apply
php artisan migrate:status
php artisan migrate:rollback --step=1   # revert the last batch
```

Every migration has a working `down()` (verified in CI on PostgreSQL). Before production migrations: take a backup (see [deployment.md](deployment.md#backups-and-restore)), run them in staging first, and prefer additive changes (new nullable columns, backfill, then constraints) over destructive ones.
