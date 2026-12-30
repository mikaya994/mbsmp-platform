1	# MBSMP Mobile API (v1)
2	
3	Base URL: `{APP_URL}/api/v1` · JSON in/out · Bearer tokens (Laravel Sanctum).
4	Used by the Android app (`android-app/`) and available to any future client.
5	
6	## Conventions
7	
8	- **Auth**: `POST /api/v1/auth/login` returns a personal access token. Send
9	  `Authorization: Bearer <token>` with every protected request.
10	- **Tenant**: the server always resolves the business from the authenticated user
11	  (`business_id` from the token owner). No request accepts a `business_id` from the client;
12	  cross-tenant IDs return **404**.
13	- **Roles**: `super_admin` uses `/super-admin/*`; `business_admin` and `staff` use the
14	  business routes. A business admin passes every business permission check; staff are checked
15	  against their roles' permissions (`App\Support\Permissions`).
16	- **Language**: send `X-Locale: en|sw` (or `Accept-Language`); validation messages and
17	  localized content (service/category names) follow it. `PUT /me/locale` stores the preference.
18	- **Errors**: `{"message": "...", "errors": {...}}` (Laravel 422) · 401 unauthenticated ·
19	  403 `{"message","code":"forbidden|business_suspended|business_expired|no_business"}` ·
20	  404 not found (also used for other tenants' records) · 429 login throttled (5 failed
21	  attempts per login+IP, 60 s lockout) and 60 req/min API throttle.
22	- **Pagination**: list endpoints accept `?page=N` and return
23	  `{"data":[...],"meta":{"current_page","last_page","total",...}}`.
24	- **Dates**: ISO-8601 strings. Money: numbers (currency code from `user.business.currency`).
25	
26	## Endpoints
27	
28	### Public / auth
29	
30	| Method | Path | Notes |
31	|---|---|---|
32	| GET | `/meta` | statuses, priorities, payment statuses, payment methods, locales |
33	| POST | `/auth/login` | `{login, password, device_name?, locale?}` → `{token, token_type, user, meta}` |
34	| POST | `/auth/logout` | revokes the current token (auth) |
35	| POST | `/auth/logout-all` | revokes every token of the user (auth) |
36	| GET | `/me` | user, business (+branding colours/logo), permissions, module flags |
37	| PUT | `/me/locale` | `{locale: en\|sw}` |
38	| PUT | `/me/password` | `{current_password, password, password_confirmation}` — revokes other tokens |
39	| GET | `/notifications` | own notifications, `?unread=1`, paginated + unread count |
40	| GET | `/notifications/unread` | `{unread, latest[5]}` for the foreground poller |
41	| POST | `/notifications/{id}/read` | own notification only (else 404) |
42	| POST | `/notifications/read-all` | marks all own notifications read |
43	
44	### Business Admin + Staff (`api.role:business_admin,staff` + `api.active`)
45	
46	Blocked with **403 `business_suspended` / `business_expired`** when the tenant's subscription
47	is suspended or expired (data is preserved; sign-in still works so the app can show the reason).
48	
49	| Method | Path | Permission | Notes |
50	|---|---|---|---|
51	| GET | `/dashboard` | — | role-aware stats, finance summary (if `finance.view`), recent requests, unread count |
52	| GET | `/lookups` | — | own services, expense categories, active staff, methods, statuses |
53	| GET | `/requests` | `requests.view`, else `jobs.view` (assigned only) | filters `status, q, assigned=me, active=1, from, to, page` |
54	| GET | `/requests/{id}` | view rule above | answers, attachments, job, payments, history, notes, `can.{process,assign,upload}` |
55	| POST | `/requests/{id}/status` | `requests.process` | `{status, note?}` → job + submission + `job_status_histories` + notify assignee + activity log |
56	| POST | `/requests/{id}/notes` | `requests.process` | `{note}` internal note |
57	| POST | `/requests/{id}/assign` | `jobs.assign` | `{assigned_to, note?}` — staff must belong to the same business (422 otherwise) |
58	| GET | `/requests/{id}/attachments/{attachmentId}` | view rule | streamed download, authorization + tenant checks |
59	| POST | `/jobs/{jobId}/status` | `jobs.process` | same as request status; staff without `jobs.view_all` only their assigned job |
60	| POST | `/jobs/{jobId}/upload` | `files.upload` | multipart `files[]` (PDF/JPG/PNG/DOC/DOCX/XLS/XLSX ≤ 5 MB) + optional `note`; marks completed |
61	| GET | `/customers` | `customers.view` | search `q`, paginated |
62	| GET | `/customers/{id}` | `customers.view` | profile + latest requests |
63	| GET | `/finance/summary` | `finance.view` | today/week/month income, expenses, stock, profit; cashbook; outstanding; income by method |
64	| GET | `/finance/income` | `finance.view` | `from, to, method, service_id, page`; `meta.period_total` |
65	| POST | `/finance/income` | `finance.income.record` | `{service_id (own), amount, transaction_at, payment_method, reference?, description?}` → 201 |
66	| GET | `/finance/expenses` | `finance.view` | `from, to, category_id, method, page`; `meta.period_total` |
67	| POST | `/finance/expenses` | `finance.manage` | `{title, expense_category_id?, amount, expense_date, expense_time?, payment_method, supplier?, reference?, description?, attachment?}` → 201 |
68	
69	All finance writes go through `DB::transaction`, write `financial_audit_logs` and an
70	`activity_logs` entry (`channel: api`), and use the same `FinanceService` math as the web module
71	(profit = income ledger − operating expenses; stock purchases kept separate; closing = opening + net).
72	
73	### Super Admin (`api.role:super_admin`)
74	
75	| Method | Path | Notes |
76	|---|---|---|
77	| GET | `/super-admin/dashboard` | business counts (total/active/expired/suspended), requests, users, open tickets, recent businesses |
78	| GET | `/super-admin/businesses` | `q, status, page`; `meta.counts` |
79	| GET | `/super-admin/businesses/{id}` | profile, counts, admins, subscription history, payments total, recent requests |
80	| POST | `/super-admin/businesses/{id}/activate` | `{note?}` |
81	| POST | `/super-admin/businesses/{id}/suspend` | `{note?}` — data preserved |
82	| POST | `/super-admin/businesses/{id}/extend` | `{days}` or `{expires_at}`, optional `action: extended\|reactivated`, `note?` |
83	
84	## Shared-hosting cron fallback (not part of the mobile API)
85	
86	`GET /cron/run?token=<CRON_TOKEN>` runs `artisan subscriptions:check` over HTTP for hosts
87	without CLI cron. Disabled (404) when `CRON_TOKEN` is empty; 403 on a wrong token.
88	
89	## Smoke + tests
90	
91	- `tests/Feature/ApiTest.php` — 13 PHPUnit tests: login/throttle, token revoke, tenant isolation,
92	  staff permission scope, assignment + notes + notifications, cross-tenant validation, finance
93	  summary math, upload validation, suspended/expired blocking, super-admin actions, notification
94	  privacy, locale/password change, cron token.
95	- `tests/smoke/api.ps1` — 32 live checks against the running server.
96	- A Playwright headless-Chromium run during development (script not shipped) drove the bundled SPA
97	  through every screen for admin, staff and super admin with zero JS errors.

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
