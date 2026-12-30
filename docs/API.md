# MBSMP Mobile API (v1)

Base URL: `{APP_URL}/api/v1` · JSON in/out · Bearer tokens (Laravel Sanctum).
Used by the Android app (`android-app/`) and available to any future client.

## Conventions

- **Auth**: `POST /api/v1/auth/login` returns a personal access token. Send
  `Authorization: Bearer <token>` with every protected request.
- **Tenant**: the server always resolves the business from the authenticated user
  (`business_id` from the token owner). No request accepts a `business_id` from the client;
  cross-tenant IDs return **404**.
- **Roles**: `super_admin` uses `/super-admin/*`; `business_admin` and `staff` use the
  business routes. A business admin passes every business permission check; staff are checked
  against their roles' permissions (`App\Support\Permissions`).
- **Language**: send `X-Locale: en|sw` (or `Accept-Language`); validation messages and
  localized content (service/category names) follow it. `PUT /me/locale` stores the preference.
- **Errors**: `{"message": "...", "errors": {...}}` (Laravel 422) · 401 unauthenticated ·
  403 `{"message","code":"forbidden|business_suspended|business_expired|no_business"}` ·
  404 not found (also used for other tenants' records) · 429 login throttled (5 failed
  attempts per login+IP, 60 s lockout) and 60 req/min API throttle.
- **Pagination**: list endpoints accept `?page=N` and return
  `{"data":[...],"meta":{"current_page","last_page","total",...}}`.
- **Dates**: ISO-8601 strings. Money: numbers (currency code from `user.business.currency`).

## Endpoints

### Public / auth

| Method | Path | Notes |
|---|---|---|
| GET | `/meta` | statuses, priorities, payment statuses, payment methods, locales |
| POST | `/auth/login` | `{login, password, device_name?, locale?}` → `{token, token_type, user, meta}` |
| POST | `/auth/logout` | revokes the current token (auth) |
| POST | `/auth/logout-all` | revokes every token of the user (auth) |
| GET | `/me` | user, business (+branding colours/logo), permissions, module flags |
| PUT | `/me/locale` | `{locale: en\|sw}` |
| PUT | `/me/password` | `{current_password, password, password_confirmation}` — revokes other tokens |
| GET | `/notifications` | own notifications, `?unread=1`, paginated + unread count |
| GET | `/notifications/unread` | `{unread, latest[5]}` for the foreground poller |
| POST | `/notifications/{id}/read` | own notification only (else 404) |
| POST | `/notifications/read-all` | marks all own notifications read |

### Business Admin + Staff (`api.role:business_admin,staff` + `api.active`)

Blocked with **403 `business_suspended` / `business_expired`** when the tenant's subscription
is suspended or expired (data is preserved; sign-in still works so the app can show the reason).

| Method | Path | Permission | Notes |
|---|---|---|---|
| GET | `/dashboard` | — | role-aware stats, finance summary (if `finance.view`), recent requests, unread count |
| GET | `/lookups` | — | own services, expense categories, active staff, methods, statuses |
| GET | `/requests` | `requests.view`, else `jobs.view` (assigned only) | filters `status, q, assigned=me, active=1, from, to, page` |
| GET | `/requests/{id}` | view rule above | answers, attachments, job, payments, history, notes, `can.{process,assign,upload}` |
| POST | `/requests/{id}/status` | `requests.process` | `{status, note?}` → job + submission + `job_status_histories` + notify assignee + activity log |
| POST | `/requests/{id}/notes` | `requests.process` | `{note}` internal note |
| POST | `/requests/{id}/assign` | `jobs.assign` | `{assigned_to, note?}` — staff must belong to the same business (422 otherwise) |
| GET | `/requests/{id}/attachments/{attachmentId}` | view rule | streamed download, authorization + tenant checks |
| POST | `/jobs/{jobId}/status` | `jobs.process` | same as request status; staff without `jobs.view_all` only their assigned job |
| POST | `/jobs/{jobId}/upload` | `files.upload` | multipart `files[]` (PDF/JPG/PNG/DOC/DOCX/XLS/XLSX ≤ 5 MB) + optional `note`; marks completed |
| GET | `/customers` | `customers.view` | search `q`, paginated |
| GET | `/customers/{id}` | `customers.view` | profile + latest requests |
| GET | `/finance/summary` | `finance.view` | today/week/month income, expenses, stock, profit; cashbook; outstanding; income by method |
| GET | `/finance/income` | `finance.view` | `from, to, method, service_id, page`; `meta.period_total` |
| POST | `/finance/income` | `finance.income.record` | `{service_id (own), amount, transaction_at, payment_method, reference?, description?}` → 201 |
| GET | `/finance/expenses` | `finance.view` | `from, to, category_id, method, page`; `meta.period_total` |
| POST | `/finance/expenses` | `finance.manage` | `{title, expense_category_id?, amount, expense_date, expense_time?, payment_method, supplier?, reference?, description?, attachment?}` → 201 |

All finance writes go through `DB::transaction`, write `financial_audit_logs` and an
`activity_logs` entry (`channel: api`), and use the same `FinanceService` math as the web module
(profit = income ledger − operating expenses; stock purchases kept separate; closing = opening + net).

### Super Admin (`api.role:super_admin`)

| Method | Path | Notes |
|---|---|---|
| GET | `/super-admin/dashboard` | business counts (total/active/expired/suspended), requests, users, open tickets, recent businesses |
| GET | `/super-admin/businesses` | `q, status, page`; `meta.counts` |
| GET | `/super-admin/businesses/{id}` | profile, counts, admins, subscription history, payments total, recent requests |
| POST | `/super-admin/businesses/{id}/activate` | `{note?}` |
| POST | `/super-admin/businesses/{id}/suspend` | `{note?}` — data preserved |
| POST | `/super-admin/businesses/{id}/extend` | `{days}` or `{expires_at}`, optional `action: extended\|reactivated`, `note?` |

## Shared-hosting cron fallback (not part of the mobile API)

`GET /cron/run?token=<CRON_TOKEN>` runs `artisan subscriptions:check` over HTTP for hosts
without CLI cron. Disabled (404) when `CRON_TOKEN` is empty; 403 on a wrong token.

## Smoke + tests

- `tests/Feature/ApiTest.php` — 13 PHPUnit tests: login/throttle, token revoke, tenant isolation,
  staff permission scope, assignment + notes + notifications, cross-tenant validation, finance
  summary math, upload validation, suspended/expired blocking, super-admin actions, notification
  privacy, locale/password change, cron token.
- `tests/smoke/api.ps1` — 32 live checks against the running server.
- A Playwright headless-Chromium run during development (script not shipped) drove the bundled SPA
  through every screen for admin, staff and super admin with zero JS errors.

## Account security & password recovery (v1)

| Method | Path | Body | Notes |
|---|---|---|---|
| POST | `/auth/forgot-password` | `{email}` | Always returns the same generic message (no account enumeration). Emails a 6-digit OTP valid 5 min, single-use; throttled 6/min, 60 s resend cooldown, max 5/hour. |
| POST | `/auth/verify-otp` | `{email, otp}` | 422 `errors.otp` on wrong/expired/reused/burned code (5 attempts max). Returns `{reset_token, email}`. |
| POST | `/auth/reset-password` | `{email, token, password, password_confirmation}` | Strong password (8+, upper, lower, number). Consumes token, revokes all sessions/API tokens, sends confirmation email. |
| GET | `/me` | — | User payload now includes `status` and `is_demo`. |
| PUT | `/me/password` | `{current_password, password, password_confirmation}` | Strong password rule; other tokens revoked, confirmation email sent. |

Login for blocked/suspended/disabled accounts returns **403** with
`{"message":"...","code":"account_blocked|account_suspended|account_disabled","account_status":"..."}`.
`GET /meta` includes `app.demo_mode` and `app.version` 1.1.0. All account status changes record
`account_management_logs` + `activity_logs` + `email_logs`.
