# TrivCash

Credit card rewards and travel-savings platform for India: a Laravel 13 monolith (public website, customer web app, admin panel, REST API) and a Flutter app for Android and iOS that uses the same API and the same rules engine.

TrivCash prefers "we don't know" to a confident guess. Every recommendation shows the rules, sources, verification dates, assumptions and missing data behind it. Manually entered data, estimates, stale data and unconnected live data are labelled as such.

## Repository layout

```
backend/                Laravel 13 app (PHP 8.4)
  app/Domain/           Framework-free rewards engine and travel calculators (unit tested)
  app/Services/         Comparison, rule workflow, billing, privacy, support, assistant
  app/Integrations/     Provider contracts, registry, Razorpay + OpenAI-compatible providers
  app/Http/Controllers/ Public, App (customer), Admin, Api/V1
  resources/views/      Blade: public site, customer app, admin panel
  routes/               web.php, admin.php, api.php (/api/v1), webhooks.php, console.php (scheduler)
  database/             Migrations, seeders (reference data + labelled demo data), factories
  tests/                Unit + feature tests (PHPUnit)
mobile/                 Flutter app (Riverpod, go_router, Dio, flutter_secure_storage)
docs/                   Architecture, database, API (OpenAPI), security, deployment, integrations,
                        admin and user guides, mobile/app-store, compliance and blockers, test results
tools/                  Doc generators
.github/workflows/      CI (Laravel on SQLite + PostgreSQL, audits, Flutter analyze/test/build)
```

## Quick start (local)

```bash
cd backend
composer install && npm ci && npm run build
cp .env.example .env && php artisan key:generate
touch database/database.sqlite && php artisan migrate --seed      # seeds reference data + labelled demo catalogue
php artisan trivcash:create-admin you@example.com --name="Your Name"
php artisan serve                       # http://localhost:8000  (admin: /admin)
php artisan queue:work                  # in another terminal (exports, notifications)
php artisan schedule:work               # in another terminal (reminders, expiry, purges)
php artisan test
```

Mobile: see [docs/mobile.md](docs/mobile.md).

## Documentation

| Topic | File |
|---|---|
| Architecture and design decisions | [docs/architecture.md](docs/architecture.md) |
| Database schema, units and rounding | [docs/database.md](docs/database.md) |
| REST API (OpenAPI 3.1) | [docs/api.md](docs/api.md), [docs/api/openapi.json](docs/api/openapi.json) |
| Security controls and checklist | [docs/security.md](docs/security.md) |
| Local setup, deployment, operations, backups, rollback | [docs/deployment.md](docs/deployment.md) |
| Integrations and how to enable them | [docs/integrations.md](docs/integrations.md) |
| Admin guide (first admin, roles, rules workflow) | [docs/admin-guide.md](docs/admin-guide.md) |
| User guide | [docs/user-guide.md](docs/user-guide.md) |
| Flutter, store release and billing notes | [docs/mobile.md](docs/mobile.md) |
| Legal/compliance review items and external blockers | [docs/compliance-and-blockers.md](docs/compliance-and-blockers.md) |
| What was tested, and what was not | [docs/test-results.md](docs/test-results.md) |

## Status in one paragraph

Built and tested: the public site, customer web app, admin panel, API, rules engine, travel calculators, rule review workflow, support, privacy export/deletion, entitlements, webhook handling and the Flutter app. Not live until configured: payments (Razorpay keys + test-mode verification), the AI assistant (provider key), production email. Not implemented beyond interfaces because they need partner agreements: live fares, award availability, balance sync, bill payment, credit score, insurance, lending, gift card fulfilment, SMS and push. The catalogue ships with **fictional demo data only**; real card rules must be entered and reviewed by your team from official sources.
