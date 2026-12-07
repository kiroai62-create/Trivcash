# Admin guide

## Create the first admin safely

On the server (never through the web):

```bash
cd backend
php artisan trivcash:create-admin you@trivcash.com --name="Your Name" --role=super_admin
# password is prompted without echo; for automation:
printf '%s' "$ADMIN_PASSWORD" | php artisan trivcash:create-admin you@trivcash.com --name="Your Name" --password-stdin
```

Sign in at `/admin/login` (or your `ADMIN_DOMAIN`). You must enrol an authenticator app and save the recovery codes before anything else is accessible. Keep super admins to two or three people.

## Roles

| Role | Can |
|---|---|
| Super admin | Everything, including admins and roles |
| Content editor | Catalogue (issuers, cards, programmes, categories, merchants), draft/submit rules, offers, transfer rules, pages, FAQs, announcements. Cannot publish rules |
| Rules reviewer | Review, publish, reject, disable and restore rules |
| Support agent | Support tickets; customer account summaries (no wallet details) |
| Finance | Plans, entitlements, affiliate partners and placements |
| Auditor | Read-only: audit log, jobs, integration status, catalogue, rules |

Sensitive actions ask for your password and a fresh code (valid 10 minutes): plan and entitlement changes, deletions, feature flags, integration toggles, rule disable/restore, user suspension, admin management.

## Adding card and reward data

1. **Issuer** and **network** (networks are seeded).
2. **Reward programme** (type card/airline/hotel). Set a reference value per point only if you can justify it (e.g. the issuer's statement-credit rate) and record the basis and source. Leave it blank otherwise: cards then show points but are not ranked in rupees.
3. **Card product**: fees (₹, before GST), forex markup (%), lounge access, benefits, official URL, tags. Keep status **Draft** until rules are ready, then **Published**.
4. **Reward rules** (Catalogue → Reward rules → New rule). One rule per behaviour, e.g. "Base rate", "Dining 5x", "Fuel exclusion", "Wallet loads excluded".
   - *Base earn rate*: points per ₹ spend block (e.g. 2 points per ₹150).
   - *Category/merchant earn rate*: replaces the base rate for that category/merchant, unless "earned in addition to the base rate" is ticked.
   - *Cashback*: percent; with optional caps.
   - *Exclusion*: no rewards for a category, merchant or payment method.
   - Caps: per transaction, statement cycle, calendar month, quarter or year.
   - Payment methods: limit or exclude online, in-store, UPI on credit card, wallet load, EMI.
   - **Source URL and "verified at" are required before review.**
5. **Test** the draft with sample purchases on the rule page. The result uses this draft in place of the live version and is not saved.
6. **Submit for review**. A *different* admin with Rules reviewer or Super admin role approves and publishes, or rejects with notes.
7. Published versions are used immediately by the web app, public calculator and mobile app.

### Changing or fixing a rule

- Never edit a published version. Click **New draft from this**, change it, test, submit, publish. The old version becomes *superseded*.
- **Disable** stops a rule affecting comparisons immediately (e.g. terms withdrawn).
- **Restore this version** re-publishes an earlier superseded or disabled version as a new version (audit-logged).

### Keeping data fresh

**Overview → Data freshness** lists rules, cards, offers and transfer routes not verified in 90 days, and published cards with no live rules. Open the official source, then on the record's edit page use **Record a source check**: *Confirmed* sets the verification date to now; *Changed* means you must edit the record (and for rules, create a new version). Rules older than 365 days are ignored by the engine automatically.

## Offers and gift cards

Create the offer (type, merchant, benefit, caps, minimum spend, dates, eligible cards/issuers/networks/categories, payment methods, whether card rewards also apply, terms, source). Only **Active** offers with a verification date and within their dates are shown to users or used in comparisons. For gift cards, add **Gift card details** (where usable, restrictions, validity, refund rules). Gift card purchase stays unavailable.

Mark paid placements as **Sponsored** and link the affiliate partner. They are labelled everywhere and never change ranking.

## Plans and pricing

Plans are seeded without prices. To sell a plan: set price, GST rate, interval and provider plan ID, then tick "Open for purchase". This only takes effect when payments are configured and enabled. Entitlements (limits per feature) are enforced on the server for web and mobile.

## Support

Payment tickets are escalated and marked high priority automatically. Replies can be public or internal notes (internal notes are never shown to users or returned by the API). Never ask users for card numbers, CVV, OTP, PIN or passwords.

## Enabling or disabling providers

See [integrations.md](integrations.md). Enable only after setting environment variables, then run the health check.

## Removing demo data before launch

```bash
php artisan trivcash:demo --remove
```
