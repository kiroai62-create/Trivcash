# Security

This describes controls implemented in code and how they are tested. It is not a certification or a claim of compliance with any standard. An independent penetration test and code review are recommended before launch.

## Data TrivCash does not collect

Full card numbers, CVV, card PIN, banking passwords and OTPs. Enforced by:
- No such fields anywhere in the schema or forms.
- `SensitiveDataDetector` (Luhn-checked 13–19 digit numbers, CVV/OTP/PIN/password patterns) rejects support tickets, contact messages and assistant questions that contain them; card nicknames reject long digit runs.
- `AuditLogger::redact` masks card-like numbers and drops keys like password/token/secret/otp/cvv/pin/api_key.

## Authentication

| Control | Implementation |
|---|---|
| Password hashing | Laravel `hashed` cast (bcrypt, 12 rounds) |
| Password policy | min 10, max 128, mixed case + number; in production also checked against known breaches (`uncompromised()`, k-anonymity API) |
| Session login | session regenerated on login and MFA; invalidated + CSRF token regenerated on logout |
| Account enumeration | identical messages for unknown email / wrong password; password reset always returns the same message |
| Email verification | signed, 60-minute links; `verified` middleware on the app and API |
| Password reset | 30-minute tokens; reset signs out all sessions and revokes API tokens |
| User MFA | optional TOTP (RFC 6238, pragmarx/google2fa) with replay protection and 8 hashed single-use recovery codes; secret encrypted at rest |
| API tokens | Sanctum personal access tokens, expiring (30 days default), revocable per device or all; never in URLs; stored in Keychain/Keystore on mobile |
| Admin auth | separate `admins` table and guard; **mandatory** TOTP enrolment; MFA checked on every request; 30-minute idle timeout; password + fresh TOTP re-auth (10 min) for sensitive actions; optional IP allowlist and separate admin domain |
| Suspension | checked on every web and API request; suspension revokes tokens and sessions |

## Authorization

- Every customer record is fetched through `$request->user()->relation()->findOrFail()` (`Controller::owned`) and then checked by `OwnedResourcePolicy`. Foreign IDs return 404.
- Cross-record references in input are validated against ownership (`user_card_id`, `loyalty_account_ids`, `user_card_ids` in comparisons, `payment_id` in refunds).
- Admin permissions are checked server side by `admin.can:` middleware and per-resource in `ResourceController`; hidden buttons are cosmetic only. Rule publishing requires a different admin from the author.
- Admins cannot see customers' card holdings, balances or comparisons in the panel; user views are audit-logged.
- Tests: `tests/Feature/AuthorizationTest.php` (web + API IDOR for cards, balances, comparisons, travel, goals, tickets, exports, user offers), `AdminAccessTest.php`, `RuleWorkflowTest.php`.

## Web and API hardening

- CSRF on all browser forms (webhooks excluded, signature-verified instead). API is token-only (Sanctum `stateful` = none) so it has no CSRF surface.
- Cookies: HttpOnly, SameSite=Lax, Secure by default in production, encrypted session payloads.
- Headers on every response: strict CSP with per-request nonce (`default-src 'self'`, no `unsafe-inline`/`unsafe-eval`, `frame-ancestors 'none'`, `object-src 'none'`, `base-uri 'self'`, `form-action 'self'`), `X-Frame-Options: DENY`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, COOP/CORP, HSTS in production over HTTPS, `Cache-Control: no-store` for authenticated pages.
- Output: Blade escaping everywhere; Markdown content rendered with raw HTML stripped and unsafe links disabled; AI answers stripped of tags.
- SQL: Eloquent/query builder bindings only; `LIKE` input escaped.
- Mass assignment: explicit `#[Fillable]` on every model; workflow fields (status, reviewer, user_id) set explicitly; `preventSilentlyDiscardingAttributes` outside production.
- Redirects: payment checkout only redirects to `https://*.razorpay.com` or `rzp.io`; notification links only to the app's own URL.
- SSRF: the server fetches only configured provider base URLs from the environment, never user-supplied URLs.
- CSV export: formula injection neutralised (`CsvSafe`).
- Input limits: string length limits on every field, amount ≤ ₹1 crore, points ≤ 1 billion, pagination ≤ 100, webhook body ≤ 256 KB.
- Errors: JSON envelope without traces; `APP_DEBUG=false` in production.
- Exports: private disk, owner-only download (password confirmation on web, bearer token on API), expiry after 48 h, deleted by scheduler.
- Webhooks: HMAC-SHA256 over the raw body with `hash_equals`; events stored with unique (provider, event_id); duplicates acknowledged without reprocessing; payment records unique by provider payment ID.
- Dependencies: `composer audit` and `npm audit --omit=dev --audit-level=high` in CI.

## Mobile

- Token in `flutter_secure_storage` (Keychain / Android Keystore-backed). No secrets compiled into the app; only the API base URL.
- Release builds refuse non-HTTPS API URLs; Android `usesCleartextTraffic=false`, `allowBackup=false`; only the INTERNET permission.
- No logging of tokens or request bodies. 401 clears the token and returns to sign-in.
- No certificate pinning: it needs a documented rotation and recovery plan first (see mobile.md).

## Logging and audit

`audit_logs` records sign-ins (success/failure as email hash), MFA events, password changes, wallet changes, rule workflow transitions, admin CRUD, integration toggles, user views, suspensions, exports and deletions. Never: passwords, tokens, OTPs, secrets, card data, assistant text.

## Pre-launch security checklist

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, unique `APP_KEY`, `IP_HASH_KEY` set
- [ ] HTTPS only, HSTS, `TRUSTED_PROXIES` set correctly behind the load balancer
- [ ] Admin on a separate host (`ADMIN_DOMAIN`) and/or `ADMIN_IP_ALLOWLIST`
- [ ] Redis for sessions/cache/queue with a password, not exposed publicly
- [ ] Database user with least privilege; TLS to the database; encrypted backups
- [ ] `TRIVCASH_RULES_ALLOW_SELF_REVIEW=false`
- [ ] Demo data removed (`php artisan trivcash:demo --remove`)
- [ ] Legal pages reviewed by counsel
- [ ] Mail SPF/DKIM/DMARC configured
- [ ] Independent penetration test, including IDOR and admin panel
- [ ] Error monitoring configured, with PII scrubbing
- [ ] Incident and breach-response contacts documented (CERT-In reporting timelines apply in India)
