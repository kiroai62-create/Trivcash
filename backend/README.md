# TrivCash backend (Laravel 13)

Public website, customer web app, admin panel, `/api/v1` REST API, queues and scheduler. Setup and operations: [../docs/deployment.md](../docs/deployment.md). Architecture: [../docs/architecture.md](../docs/architecture.md).

```bash
composer install && npm ci && npm run build
cp .env.example .env && php artisan key:generate
touch database/database.sqlite && php artisan migrate --seed
php artisan serve
php artisan test
```
