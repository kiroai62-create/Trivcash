# Setup, deployment and operations

## 1. Local development

Requirements: PHP 8.4 (extensions: bcmath, intl, mbstring, pdo_sqlite or pdo_pgsql, zip, sodium), Composer 2, Node 22, optionally PostgreSQL 17, Redis 7, Mailpit.

```bash
cd backend
composer install
npm ci && npm run build          # or `npm run dev` for hot reload
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed       # reference data; asks before seeding the FICTIONAL demo catalogue
php artisan trivcash:create-admin admin@example.com --name="Local Admin"
php artisan serve                # http://localhost:8000
php artisan queue:work           # second terminal
php artisan schedule:work        # third terminal
```

### Local email

`MAIL_MAILER=log` writes emails (including verification and reset links) to `storage/logs/laravel.log`. For a mail UI run Mailpit and set `MAIL_MAILER=smtp`, `MAIL_HOST=127.0.0.1`, `MAIL_PORT=1025`, then open http://localhost:8025.

### Tests

```bash
php artisan test                         # SQLite in memory
DB_CONNECTION=pgsql DB_DATABASE=trivcash_test php artisan test   # against PostgreSQL
vendor/bin/pint --test                   # code style
```

## 2. Environment variables

All are documented inline in [`backend/.env.example`](../backend/.env.example). Production must set at least: `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY`, `APP_URL`, `DB_*` (PostgreSQL), `REDIS_*`, `SESSION_DRIVER=redis`, `CACHE_STORE=redis`, `QUEUE_CONNECTION=redis`, `MAIL_*`, `IP_HASH_KEY`, `TRUSTED_PROXIES`, and ideally `ADMIN_DOMAIN`. Keep secrets in a secret manager and inject them as environment variables; never commit `.env`.

## 3. Production topology (minimum)

| Component | Recommendation | Notes |
|---|---|---|
| App servers | 2 × small VMs/containers (2 vCPU, 4 GB) behind a load balancer | PHP-FPM 8.4 + Nginx, OPcache on |
| Queue workers | 1 worker process (scale with exports/notifications) | Supervisor or systemd |
| Scheduler | exactly one cron entry on one host (tasks use `onOneServer`) | requires a shared cache (Redis) |
| PostgreSQL 17 | managed service, automated backups + PITR, TLS | paid service |
| Redis 7 | managed, password, private network | sessions, cache, queues, rate limits |
| Object storage | optional for exports (S3-compatible, private bucket, SSE) | set `EXPORTS_DISK_DRIVER=s3` and configure the disk |
| Email | transactional provider with SPF/DKIM/DMARC | paid service |
| Error monitoring | any Laravel-supported service | scrub PII; paid service |

This is sized for launch traffic, not load tested. Run a load test (see section 9) before marketing pushes.

## 4. Deploy steps

```bash
git fetch && git checkout <release-tag>
cd backend
composer install --no-dev --optimize-autoloader --no-interaction
npm ci && npm run build
php artisan down --render="errors::503" --retry=60      # optional for risky migrations
php artisan migrate --force
php artisan db:seed --class=RolesAndPermissionsSeeder --force
php artisan db:seed --class=PlatformSeeder --force       # idempotent reference data, no prices
php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan event:cache
php artisan queue:restart
php artisan up
```

Never run `DemoCatalogueSeeder` in production; it refuses to run there.

### Queue worker (systemd example)

```ini
[Service]
User=www-data
WorkingDirectory=/var/www/trivcash/backend
ExecStart=/usr/bin/php artisan queue:work redis --sleep=3 --tries=3 --max-time=3600
Restart=always
```

### Scheduler (cron, one host)

```
* * * * * cd /var/www/trivcash/backend && php artisan schedule:run >> /dev/null 2>&1
```

The admin "Background jobs" page warns if `scheduler_heartbeat` is older than 15 minutes.

## 5. Web server and HTTPS

```nginx
server {
    listen 443 ssl http2;
    server_name trivcash.com;
    root /var/www/trivcash/backend/public;
    ssl_certificate     /etc/letsencrypt/live/trivcash.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/trivcash.com/privkey.pem;
    ssl_protocols TLSv1.2 TLSv1.3;
    client_max_body_size 1m;
    index index.php;
    location / { try_files $uri $uri/ /index.php?$query_string; }
    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_hide_header X-Powered-By;
    }
    location ~ /\.(?!well-known) { deny all; }
    location ~* \.(css|js|svg|png|woff2)$ { expires 30d; add_header Cache-Control "public, immutable"; try_files $uri =404; }
}
server { listen 80; server_name trivcash.com; return 301 https://$host$request_uri; }
```

Security headers are set by the application (`SecurityHeaders` middleware); do not add conflicting CSP headers in Nginx. Use a separate `server` block for `ADMIN_DOMAIN` (same root) and optionally restrict it by IP at the edge too.

## 6. Monitoring and logs

- Health check: `GET /up` (Laravel's built-in; returns 200 without details).
- Logs: `storage/logs/laravel-*.log` (daily, 30 days). Ship to your log platform. Logs contain event names and IDs, not request bodies or secrets.
- Watch: 5xx rate, queue depth and age (admin → Background jobs), failed jobs, webhook failures, scheduler heartbeat, integration health (admin → Integrations), login failure spikes (`auth.login_failed` in `audit_logs`).

## 7. Backups and restore

- PostgreSQL: daily full backup + point-in-time recovery, retained 30 days, encrypted, stored in a different account/region.
- Export files are temporary (48 h) and need no backup.
- **Restore drill (do quarterly):** restore the latest backup into a fresh database, point a staging app at it, run `php artisan migrate:status` and the smoke checks (`/up`, sign in, open a comparison), then record the time taken.
- Deleted accounts are purged from the live database; they remain in backups until those expire. State this in the privacy policy (it does) and keep backup retention short.

## 8. Rollback

1. `php artisan down`.
2. Check out the previous release tag; `composer install --no-dev`; `npm ci && npm run build`.
3. If the release ran migrations, `php artisan migrate:rollback --step=<n>` (each migration has a tested `down()`), or restore the pre-deploy backup if a migration was destructive.
4. Re-cache config/routes/views, `php artisan queue:restart`, `php artisan up`.
5. If a reward rule caused bad results, roll back that rule in the admin panel instead (Reward rules → version → Restore).

## 9. Before launch

- Load test the comparison and dashboard endpoints at your expected peak (e.g. k6 at 50–100 RPS) on staging with production-sized data.
- Run the [security checklist](security.md#pre-launch-security-checklist).
- Complete the items in [compliance-and-blockers.md](compliance-and-blockers.md).

## 10. Data deletion and retention

| Data | Retention | Mechanism |
|---|---|---|
| Account and wallet | until deletion + 14-day grace | `purge_deleted_accounts` |
| Saved comparisons | 365 days | `prune_retention` |
| Audit logs | 730 days | `prune_retention` |
| Data exports | 48 hours | `prune_exports` |
| Payment records | statutory period; user link removed on deletion | `payments.user_id` nulled |
| Backups | per backup policy (recommend ≤ 30 days) | provider |

All are configurable via `TRIVCASH_*` variables.
