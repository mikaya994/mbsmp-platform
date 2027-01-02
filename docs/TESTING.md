# MBSMP Testing Documentation

Two layers of verification ship with the project:

1. **Automated PHPUnit tests** (12 authored feature suites = 86 tests + 2 Laravel scaffold examples) against a dedicated MySQL database `mbsmp_test` (RefreshDatabase transactions). Last full run: **88 passed, 0 failed** (incl. AccountSecurityTest 13 tests and ProductionDeliveryTest 7 tests). Super Admin credential tests: dashboard + Users list show every username and the stored password (never the bcrypt hash), the owner can set any account's password (validated, revokes sessions/tokens, audited), non-Super-Admins get 403, and passwords set through staff creation, self-service change, OTP reset and owner updates stay in sync.
2. **Live HTTP smoke scripts** (`tests/smoke/*.ps1`) for the running app on `http://127.0.0.1:8010` (route/page checks plus real form submits, tracking, builder JSON save, report downloads).
3. **Live production verification** — `node tests/smoke/production.mjs https://mbsmp-demo.onrender.com` (env `OWNER_PASS` = current Super Admin password, `NEW_PASS` = password to set): 76 checks covering the clean public surface (no demo banner/pages, APK download, two real businesses, Lakeside gone), owner login → forced password change, all Super Admin pages, creating real Business Admins from the console, every Business Admin page, the Google-Forms form builder, recording income, public customer request submission with PDF upload (reference + admin visibility), and logout. Last run: **76 passed, 0 failed**.

---

## 1. Running the Test Suite

```powershell
cd "F:\stationary system"
C:\xampp\php\php.exe artisan test
# or a single file / filter:
C:\xampp\php\php.exe artisan test --filter=TenantIsolationTest
C:\xampp\php\php.exe vendor\bin\phpunit --filter=test_login_is_throttled
```

Requirements:
- MySQL running; `mbsmp_test` database exists (the suite runs migrations on it; `phpunit.xml` sets `DB_DATABASE=mbsmp_test`, `SESSION_DRIVER=array`, `CACHE_DRIVER=array`, `MAIL_MAILER=array`).
- Do **not** point `phpunit.xml` at the dev database `mbsmp` — RefreshDatabase wipes the test DB only.

## 2. What Each Test Suite Covers

### tests/Feature/AuthAndAccessTest.php (6 tests)
- Guests are redirected from `/admin` and `/super-admin` to `/login`.
- Login with username for Super Admin → `/super-admin`; Business Admin → `/admin`; activity log entry `auth.login` created.
- Wrong password fails; inactive account is rejected.
- Login throttling: after 5 failed attempts the 6th (even with the right password) returns “Too many login attempts”.
- Staff access limited by role permission: `jobs.view` opens jobs, `settings.manage` opens settings, missing permissions return 403, `/super-admin` is 403 for staff and business admins; Super Admin cannot enter `/admin`.
- Role permission grant takes effect immediately.

### tests/Feature/TenantIsolationTest.php (5 tests)
- Category / submission / form / job / customer lists only show the logged-in business’s rows.
- Direct access to another business’s submission, job, form builder, preview, schema save, publish, category update/delete/toggle, customer, payment edit all return **404**; no foreign data mutated.
- Assigning a job to another business’s staff fails validation; payment recording against a foreign job fails validation.
- Creating a category with a foreign parent, a service with a foreign category all fail validation.
- Public form submit on business A creates customer/submission for A only (0 rows for B).

### tests/Feature/SubscriptionTest.php (6 tests)
- Expired business: admin dashboard returns 403 “subscription expired”; public home + form show “temporarily …” unavailable page; public submission is blocked; categories/forms remain in the DB.
- Super Admin extend/reactivate: status becomes active, future expiry, second subscription-history row, notification `subscription_reactivated`; admin can access dashboard again.
- Extension date not after current expiry is rejected with validation error.
- Suspend blocks dashboard & public site; activate restores both.
- `php artisan subscriptions:check` expires due businesses, writes activity log and notifies the business admin.
- Super Admin registers a business with admin account: business, settings, branding, 2 starter roles, subscription history row created; admin password hashed; duplicate admin email rejected.

### tests/Feature/FormSubmissionTest.php (7 tests)
- Public submission creates submission + reference `PREFIX-YYYY-00001`, customer, job, job status history, answers (hidden conditional answer skipped), notification to admin, activity log; success page shows the reference; next submission → `…-00002`.
- Conditional required field (`certificate_number`) is required only when `request_type = Verification`, accepted & stored when provided, ignored when hidden.
- Customer name/phone/email + invalid dropdown value produce validation errors.
- File upload + signature stored as submission/signature attachments on private disk; invalid extension and missing required file rejected (`files.document.0`, `files.document`).
- Tracking: wrong phone rejected; wrong/unverified session redirected; correct phone (case-insensitive reference, normalized phone) → result page shows reference and hides internal notes; download forbidden before delivery authorization, allowed after authorization + `customer_visible`, forbidden again when not customer-visible.
- Form builder: publish blocked without input fields; JSON schema save updates title/sections/fields/options/conditions; re-save removes dropped fields while preserving ids; duplicate creates draft copy with fields; save as template; create from template; server preview renders; unpublish; delete soft-deletes.
- Draft form → 404; expired form → closed page and submission rejected.

### tests/Feature/PaymentAndFinanceTest.php (5 tests)
- Full payment lifecycle: pending record (income 0) → confirm → partially paid (income 40, outstanding 60) → second payment 60 with confirm → job `paid` + status `payment_confirmed` + history row (income 100, outstanding 0) → refund → job recalculated to `partially_paid`, income 40. Activity logs written.
- Staff with `payments.record` only: “confirm now” checkbox ignored (pending + warning); POST confirm → 403.
- Foreign business cannot confirm/refund another business’s payment (404).
- Expenses + category creation, finance page, reports page, CSV/XLSX/PDF export all return 200; business admin gets 403 on super-admin reports.
- Dashboard and platform reports render for business admin and Super Admin.

### tests/Feature/CategoryAndCatalogTest.php (4 tests)
- 3-level nested categories created through HTTP; nested pages render publicly; moving a category under its own descendant rejected.
- Update, JSON drag-reorder (`POST /admin/categories/reorder`), visibility toggle (public list reflects), activate toggle.
- Deleting a parent with children is blocked; deleting a leaf soft-deletes and preserves services + historical submissions.
- Service create with form link, update (price formatting), public service page shows price, delete soft-deletes.

### tests/Feature/StaffAndRoleTest.php (4 tests)
- Create role with permissions, create staff with role; permission checks; role in use / system role cannot be deleted; staff validation errors.
- Staff sees only assigned jobs in list; can open own job; other’s job 403; update own job status (history + submission status synced); other’s job status/notes 403; internal notes; completed-work upload marks job `completed` with customer-visible attachment on private disk; staff without `jobs.view_all` cannot list others; supervisor with `jobs.view_all` sees both.
- Delivery authorization moves job/submission to `ready_for_delivery`, stores message; mark delivered sets `delivered` + `delivered_at`.
- Assignment flow: assign → `under_review`, assignment row + notification; accept; internal note; status update; job detail update; delete blocked while active job, allowed after cancellation (soft-deleted user).

### Unit tests
`tests/Unit/ExampleTest.php` (basic assertion) and `tests/Feature/ExampleTest.php` (home page 200) remain from the Laravel scaffold; the home page renders the platform landing.

### tests/Feature/FinanceModuleTest.php (7 tests)
- Dynamic service income per business: create form lists only own services; multiple transactions per same service/day; foreign service rejected; cross-tenant list isolation.
- Edit + reverse income: before/after audit rows (`financial_audit_logs`), reversal reason/user/time, excluded from totals, reversed rows locked from edit/reverse, activity log.
- Granular permissions: `finance.view` vs `finance.income.record` / `finance.income.manage` / `finance.approve`; another business gets 404 on edit/update/reverse.
- Expenses: category/supplier/time/receipt upload download, cross-tenant category validation + 404 receipt, reversal audit, suggested default categories installed idempotently per business only.
- Stock purchases: total auto-calculated, partial payment balance, receipt, index/filter render, inventory excluded from operating profit but cash-paid included in net cash movement, reversal updates totals.
- Cashbook: manual opening saved + carried to next day's opening, net movement and closing formula, service/category/staff filters.
- Reports: index render, PDF/XLSX/CSV exports valid, `finance.reports.view` enforced.

### tests/Feature/LocalizationTest.php (7 tests)
- Guest language switch: session + 1-year cookie remember, next request renders Swahili login, cookie-only request stays Swahili, unsupported locale 404, external redirect ignored.
- Signed-in switch keeps the user authenticated, saves `users.locale`, Swahili finance nav/page, switching back to English.
- Login saves the language picked on the login form and the dashboard renders in it.
- Swahili validation messages (scoped attribute names).
- Dynamic content `localized()` uses `*_sw` with fallback; public service page; admin saves `name_sw`.
- Form builder schema keeps `label_sw`/`placeholder_sw`/option labels and public form renders Swahili vs English.
- Public tracking page Swahili + Swahili financial report labels.

### tests/Feature/ApiTest.php (13 tests — mobile API)
- Login by email or username returns token + user + tenant + permissions + module flags + reference meta; wrong password 422; inactive account rejected.
- Protected routes need a valid bearer token (401); logout revokes the token.
- Tenant isolation: business A's request list never contains B's references; manipulated IDs on request detail / status / attachment / job endpoints return 404 both ways.
- Staff with only `jobs.view`+`jobs.process` (no `requests.view`/`jobs.view_all`) sees only assigned jobs, is blocked from finance (403 `forbidden`, dashboard `finance: null`, `staff_view: true`), can update status through `/jobs/{job}/status` but not `/requests/{id}/status`, cannot assign.
- Assign → `under_review` + assignment row + staff notification; add note; status change records history with actor and note; invalid status 422.
- Assigning a staff member from another business → 422; recording income against another business's service → 422.
- Income + expense via API (201): summary totals, profit, cashbook net/closing match; income/expense lists and lookups are tenant-scoped.
- Completed-work upload (`POST /jobs/{job}/upload`): attachment stored, job/submission completed; an `.exe` upload is rejected (422).
- Suspended business: login still succeeds with `business.status=suspended`, business endpoints 403 `business_suspended`; an expired subscription date gives 403 `business_expired`.
- Super admin API: platform dashboard, business list/search, extend +30 days, suspend, activate; business admin gets 403 on super-admin routes; unknown ID 404.
- Notification privacy: other users' notifications are invisible and cannot be marked read via ID manipulation (404); unread counter; mark-all-read.
- `PUT /me/locale` (EN/SW) switches Swahili validation messages via `X-Locale: sw`; invalid locale 422; password change verifies current password, revokes old tokens, new password logs in.
- Shared-hosting cron endpoint: 404 when `CRON_TOKEN` is empty, 403 on missing/wrong token, 200 + `subscriptions:check` output with the right token.

## 3. Smoke Scripts (live server required)

Start the server first: `php artisan serve --host=127.0.0.1 --port=8010` (and run `migrate:fresh --seed` for the credentials below).

| Script | What it verifies |
|---|---|
| `tests/smoke/smoke.ps1` | Public pages (home/services/categories/contact/track/category/service, B home, expired C shows unavailable), track seeded `ACC-…` request → result with download button, Super Admin 12 pages, Business Admin 33 pages (builder, preview, payments, finance, reports, branding…), CSV/XLSX/PDF export status 200, staff dashboard/jobs + 403 on settings/forms/super-admin, tenant B sees only own categories and gets 404 on A’s submission/form, expired business dashboard 403 blocked page. |
| `tests/smoke/workflow.ps1` | Real public submit on Business B (conditional hidden field ignored) → success page with new reference `ACG-YYYY-0000X`; tracking the new request with phone; admin builder page loads CSRF; `PUT /admin/forms/{draft}/schema` JSON → `{"ok":true}`; publish draft → published. |
| `tests/smoke/extra-pages.ps1` | Staff/role/expense edit screens 200; notifications dropdown JSON 200; create business support ticket → view; Super Admin opens ticket, responds, reply visible to business. |
| `tests/smoke/finance-locale.ps1` | Finance pages (income, purchases, cashbook, reports daily/weekly/annual) 200 for seeded admin; real income POST + list + reverse via the running app; PDF/XLSX/CSV finance exports 200; language switch to Kiswahili keeps the page and shows translated finance pages, switch back to English; guest public tracking page remembered in Swahili via session/cookie. |

Smoke scripts write real rows to the dev database. After running them, restore the pristine demo state with:
```powershell
C:\xampp\php\php.exe artisan migrate:fresh --seed
```

## 4. Manual QA Checklist (role walkthrough)

1. **Super Admin**: login → Dashboard → Businesses → Register Business (with admin + dates) → open business → Extend subscription, Suspend, Activate → add another admin → Subscriptions history → Reports (apply date filter, export CSV) → Settings → Tickets → Logs.
2. **Business Admin (ApplicationConnect)**: Dashboard → Categories (add nested, drag reorder, toggle visibility, delete blocked with child) → Services (create, link form, view on public site) → Form Builder (add fields, options, logic, save, preview, publish, duplicate, save template, create from template) → Staff (create, assign role) → Roles (edit permissions) → Branding (change color/logo, Save draft → Preview → Publish) → Settings.
3. **Public customer**: open `/applicationconnect-center` → categories → service → Open request form → multi-step Next/Previous, conditional fields show/hide, signature pad, file upload → submit → note reference → Track with reference + phone → see timeline, payment info; download completed file when authorized.
4. **Staff**: login as `staff@applicationconnect.test` → My Workspace → open assigned job → update status with note → add internal note → upload completed work → confirm job Completed; try opening another staff’s job (403).
5. **Payment**: admin → Payments → Record payment (partial, confirm) → job payment status changes → record remainder → job becomes Paid / Payment Confirmed → refund → totals recalc. Finance page filters by dates/method/staff.
6. **Expiry**: log in as `admin@lakeside.test` → blocked page with expiry notice; Super Admin extends → login works again; public site available again.
7. **Dark mode & responsive**: toggle theme (moon icon); shrink browser to phone width — sidebar collapses to hamburger, tables scroll horizontally.

## 5. Mobile API / Android Verification

| Check | How | Result |
|---|---|---|
| PHPUnit API suite | `php artisan test --filter=ApiTest` | 13 tests pass |
| Live API smoke | `powershell -File tests\smoke\api.ps1` (server on :8010, seeded demo data) | 32 checks passed: auth/401/422/throttle path, admin flows, staff restrictions, tenant isolation (B→A 404 + 422 on foreign service), super-admin dashboard/list/detail, token revocation |
| APK build | `powershell -File scripts\android\build-apk.ps1` (auto-installs JDK 17 + Android SDK 34 + Gradle 8.7 into `%LOCALAPPDATA%\MBSMP-AndroidTools`) | `BUILD SUCCESSFUL` → `android-app/dist/mbsmp-mobile-debug.apk` (0.57 MB) |
| APK inspection | `aapt2 dump badging`, zip listing, `apksigner verify` | package `com.mbsmp.mobile` v1.0.0, minSdk 24 / target 34, launchable `.MainActivity`, `assets/www/*` bundled (index.html, css, js, logo), adaptive + legacy launcher icons, splash, valid v2 debug signature |
| Bundled SPA end-to-end | headless Chromium driving `android-app/www/index.html` against the live API (Playwright, 390×844 viewport) | Business admin: login → home (cash hero, finance tiles, request tiles) → requests list → request detail → status change sheet → internal note → finance summary → record income → notifications sheet → More → language switch to Kiswahili → back to EN → logout. Staff: tabs limited to home/requests/alerts/more, no finance data. Super admin: platform dashboard → businesses list → business detail. **0 page/console errors.** |
| Not verified here | physical phone / emulator install | No Android device or emulator is attached to this PC; the APK is installable (debug-signed, v2) and the same web layer was exercised in Chromium. |
| Shared-host package | `powershell -File scripts\package-deploy.ps1` | `dist/mbsmp-deploy-<timestamp>.zip` (~12.6 MB, ~7,100 files): root `.htaccess` → `public/`, `vendor` without dev packages, `autoload_classmap.php` ≈ 6 KB (< InfinityFree's 1 MB PHP-file limit), `database/mbsmp-install.sql` (128 KB) with schema+data, `.env.production.example`, `DEPLOY-README.txt` |

## 6. Last Run Summary (this build)

```
PHPUnit: 88 passed, 0 failed (86 authored tests in 12 feature suites + 2 scaffold examples)
New suites: AccountSecurityTest (13: super admin sees every username + stored password, super admin sets a new password for any account, password flows stay synced, OTP request/verify/incorrect/expired/reused, resend cooldown + invalidation, change password, user directory without plaintext, block/unblock, disable/restore with records preserved, admin reset link, role isolation, audit logs, API OTP) and ProductionDeliveryTest (5: demo pages/banner/quick logins gone even with legacy flag, ProductionSeeder cleans samples + keeps catalogue + creates owner, owner forced to change password before console, Super Admin Email Log OTP + restriction, APK download)
Live production smoke: node tests/smoke/production.mjs https://mbsmp-demo.onrender.com — 76 passed, 0 failed; headless Edge viewports 1366x900 and 390x844 show 0 overflow and no demo text
Android: gradlew assembleDebug BUILD SUCCESSFUL → mbsmp-mobile-debug.apk (API base https://mbsmp-demo.onrender.com/api/v1, includes OTP forgot-password flow); node --check OK; no physical device/emulator available
Deploy: Render free Docker web service https://mbsmp-demo.onrender.com (PHP 8.2 Apache + SQLite, HTTPS, auto-seed on first boot); .github/workflows/keepalive.yml pings /login every 10 min
JS syntax: node --check android-app/www/js/*.js — OK
```

