# MBSMP — Multi-Business Service Management Platform

A complete, multi-tenant SaaS platform built with **Laravel 9 + Bootstrap 5 + MySQL + Vanilla JS/AJAX**.
One centralized platform serves many independent businesses: a **Super Admin** controls the platform and subscriptions, each **Business Admin** customizes their own categories, services, forms, branding and staff, **Staff** process assigned jobs according to role permissions, and **Customers** submit and track requests **without creating an account**.

> Built for XAMPP on Windows (PHP 8.0.30). Laravel 9.52.24 is the latest Laravel release compatible with PHP 8.0 (Laravel 10+ requires PHP ≥ 8.1).

---

## 1. Feature Highlights

### Super Admin console (`/super-admin`)
- Dashboard with platform KPIs, registration chart, expiring businesses, open tickets.
- Register businesses with Business Admin account, subscription start/expiry dates, initial status, starter roles — all in one transaction.
- Manage businesses: activate, suspend, extend / reactivate subscription, add/deactivate extra Business Admin accounts.
- Full subscription history for every business; global subscription history page.
- Platform reports (statuses, monthly registrations, usage per business) + CSV export.
- Platform settings, support ticket management with replies, platform-wide activity logs, account/password, notifications.

### Business Admin & Staff workspace (`/admin`)
- Role-aware dashboard: admin overview (KPIs, income chart, recent requests/jobs) or staff “My Workspace” (assigned jobs, priority, notifications).
- **Categories**: unlimited nested categories/subcategories, drag-&-drop reorder, activate/visible toggles, icon/image upload, safe soft deletion that preserves history.
- **Services**: CRUD, price/duration/icon/image, featured flag, link to a request form.
- **Dynamic Form Builder** (Google-Forms style, no code):
  - 18 field types: Short Text, Long Text, Email, Phone, Number, Date, Time, Date & Time, Dropdown, Multiple Choice, Checkboxes, File Upload, Image Upload, Yes/No, URL, Section Heading, Description Text, Signature.
  - Field settings: label, placeholder, help text, required, default value, min/max length, min/max value, allowed extensions, max file size, max files, min/max selected options, custom error message.
  - Multiple sections (customers navigate with Next/Previous), conditional logic (show/hide with ALL/ANY rule matching), drag-&-drop fields & sections, field palette, properties panel, live preview modal, server preview, publish/unpublish, duplicate, save as template, create from template, availability/expiry dates, form accent color.
- **Customer requests**: full pipeline of 11 statuses, status history (who/when/note), accept/reject shortcuts, job details (title, priority, due date, price), internal notes, assignment to staff with assignment history.
- **Jobs**: my-jobs / all-jobs views (permission based), progress updates, internal notes, completed-work uploads, delivery authorization + “mark delivered”.
- **Payments**: manual recording (pending → confirm → paid / partially paid / failed / refunded), automatic job payment status recalculation, payment confirmation permission, mobile-money-ready structure.
- **Finance**: daily/weekly/monthly income, outstanding balances, expense tracking with categories, profit & loss with date/method/staff filters, 12-month chart.
- **Financial Management module** (works for every business type, no hardcoded services):
  - **Daily Income ledger** (`/admin/finance/income`): pick any of the business's own registered services (loaded dynamically), amount, date & time, method (Cash / Mobile Money / Bank / Other), reference, notes, recorded-by; multiple transactions per service per day; edit with before/after audit; reverse (void) with reason — reversed rows stay in history and are excluded from totals.
  - **Expenses** (`/admin/expenses`): dynamic expense categories (CRUD, English + Kiswahili names, one-click suggested defaults), time, supplier, receipt/attachment upload, reversal with audit, soft delete only.
  - **Stock & product purchases** (`/admin/finance/purchases`): product, quantity, unit, unit price, auto total cost, supplier, purchase date, payment status (unpaid / partial / paid) + amount paid, payment method, reference, receipt upload — recorded as inventory purchases, never auto-COGS.
  - **Daily Cashbook** (`/admin/finance/cashbook`): opening balance (manual per date, carried forward), total income, operating expenses paid, stock paid, net movement, closing balance, outstanding payments, 14-day trend chart, day transaction list; filters by date, service, category, method and staff. Closing = Opening + (Income − Expenses − Stock paid).
  - **Financial Reports & Analytics** (`/admin/finance/reports`): daily / weekly / monthly / annual period grouping, revenue, operating expenses, operating profit (Revenue − operating expenses), stock purchases (separate), stock paid, opening/closing cash, net cash movement, outstanding, income by service, expenses by category, payment-method and staff summaries, transaction tables + Chart.js; export **PDF / Excel (XLSX) / CSV**.
  - **Audit & permissions**: every create/update/reverse/opening is written to `financial_audit_logs` (+ activity log); new granular permissions `finance.income.record`, `finance.income.manage`, `finance.purchases.manage`, `finance.approve`, `finance.reports.view` alongside existing `finance.view` / `finance.manage`; all queries, validation and route-model binding are tenant-scoped (404 across businesses).
- **Multilingual interface (English & Kiswahili)**:
  - Language selector (`English | Kiswahili`) in the admin topbar, guest/login screen, account page and public business websites; `/language/{locale}` remembers the choice for signed-in users (`users.locale`), guests (session + 1-year `locale` cookie), keeps the current page, never logs out, and a small JS snapshot restores unsaved form input after switching.
  - Translation files `lang/en` + `lang/sw` for app/navigation/auth/account/public/common strings and the whole finance module, plus full Swahili `validation.php`, `auth.php`, `passwords.php`, `pagination.php`.
  - Bilingual dynamic content: categories, services, forms, sections, fields, options, expense categories and branding texts have optional `*_sw` columns edited in the existing admin forms/builder and rendered by locale with graceful fallback to the base language when no translation is given. Business names/logos are never auto-translated.
- **Reports**: requests by status/category/service, staff performance, income/expense/profit, outstanding; filters by date; export **CSV / Excel (XLSX) / PDF**; Chart.js dashboards.
- **Staff & RBAC**: create staff accounts, custom roles with granular permissions, built-in Staff/Senior Staff roles, per-module route permission middleware.
- **Branding**: colors, fonts, logo, favicon, banner, welcome/about/footer text, contact info, WhatsApp, social links — save draft, preview draft, publish to live site.
- **Business settings**: profile, currency, timezone, reference prefix, payment instructions, submission toggle, notification options, SEO fields.
- **Notifications** (in-app bell + notifications page; mail channel through Laravel mailer; WhatsApp channel stub ready), **Activity logs**, **Support tickets**, account/password pages.

### Public business websites (`/{business-slug}`)
- Branded Home, About Us, Our Services, Categories, Category, Service Details, Contact, Track Your Request.
- Dynamic form rendering straight from the database (no hardcoded questions) with client+server conditional logic, multi-step sections, signature pad, file uploads, validation.
- Submission creates a unique reference number (`PREFIX-YYYY-00001`), customer record, job, status history, notifications and activity log.
- Tracking requires reference + phone number; shows status timeline, submitted answers, payment summary, payment instructions and authorized completed-work downloads (session-verified, never public storage paths).
- Expired/suspended businesses show an unavailable page and block submissions; all data is preserved.

### Security & tenancy
- Global `BelongsToBusiness` scope + explicit ownership checks on every controller action + tenant-scoped validation rules (`Rule::exists(...)->where('business_id', ...)`).
- Role middleware (`role`), permission middleware (`permission`), business-subscription middleware (`business.active`), forced password change middleware.
- CSRF on all forms, Blade escaping (XSS), Eloquent bindings (SQL injection), bcrypt password hashing, login rate limiting (5 attempts / minute per login+IP), password reset + change, private file storage (`storage/app/private/...`) served only through authorized controllers, MIME/extension/size validation.
- Activity logging across logins, business lifecycle, categories, forms, requests, payments, uploads, staff and roles.

---

## 2. Technology Stack

| Layer | Used |
|---|---|
| Backend | Laravel 9.52.24 (PHP 8.0.30 from XAMPP), MVC, Form Requests-style validation, middleware, policies-style ownership checks, service classes (`app/Services`) |
| Database | MySQL / MariaDB 10.4 (XAMPP), Eloquent ORM, migrations, seeders, transactions, soft deletes |
| Frontend | Bootstrap 5.3.3, Bootstrap Icons 1.11.3 (both served locally from `public/vendor`), Chart.js 4.4.3, Vanilla JS + AJAX (`fetch`), Blade components/partials |
| Files | Laravel Storage (private local disk), files downloaded through controllers only |
| PDF / Excel | `barryvdh/laravel-dompdf` 2.x, `phpoffice/phpspreadsheet` 1.x |
| Charts | Chart.js |
| API | Laravel Sanctum personal-access tokens, `/api/v1` JSON controllers (`app/Http/Controllers/Api`), `api.locale` / `api.active` / `api.permission` / `api.role` middleware |
| Android | Java 17 + WebView shell + JavaScript bridge (`android-app/`), bundled vanilla-JS SPA, Gradle 8.7 / AGP 8.5.2, SDK 34, no third-party runtime libs |
| Tests | PHPUnit 9 (66 tests), PowerShell smoke scripts (web + API), headless-Chromium SPA E2E |
| Environment | XAMPP (Apache + MySQL + PHP 8.0.30), VS Code / Cursor; Android build toolchain auto-installed to `%LOCALAPPDATA%\\MBSMP-AndroidTools` |

---

## 3. Installation on XAMPP (Windows)

### 3.1 Prerequisites
- XAMPP installed (Apache, MySQL, PHP 8.0.x) — on this machine at `C:\xampp`.
- PHP extensions enabled: `pdo_mysql`, `mysqli`, `mbstring`, `openssl`, `fileinfo`, `zip`, `gd` (the project enabled `extension=gd` in `C:\xampp\php\php.ini` for signatures/Excel/PDF).
- The project folder can live anywhere (this install lives at `F:\stationary system`). PHP and Composer are run from `C:\xampp\php\php.exe`; a copy of Composer is bundled at `composer.phar`.

### 3.2 Steps
```powershell
# 1. Start MySQL (and optionally Apache) in the XAMPP Control Panel.

# 2. Create databases
C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS mbsmp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE DATABASE IF NOT EXISTS mbsmp_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 3. Go to the project
cd "F:\stationary system"

# 4. Environment (already present for this install; for a fresh copy: copy .env.example .env)
C:\xampp\php\php.exe artisan key:generate

# 5. Install PHP dependencies (vendor/ is already installed; only needed after a fresh clone)
C:\xampp\php\php.exe composer.phar install --no-security-blocking

# 6. Create tables + sample data (Super Admin, Business A, Business B, expired Business C)
C:\xampp\php\php.exe artisan migrate:fresh --seed

# 7. Run the platform
C:\xampp\php\php.exe artisan serve --host=127.0.0.1 --port=8010
```
Open **http://127.0.0.1:8010**.

> Port 8000 was already occupied on this machine by another PHP app, so the project uses **8010** (`APP_URL=http://127.0.0.1:8010`).

### 3.3 Serving with Apache (optional, without `artisan serve`)
Point a virtual host’s DocumentRoot to the `public` folder, e.g. in `C:\xampp\apache\conf\extra\httpd-vhosts.conf`:
```apache
<VirtualHost *:80>
    ServerName mbsmp.local
    DocumentRoot "F:/stationary system/public"
    <Directory "F:/stationary system/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```
Add `127.0.0.1 mbsmp.local` to `C:\Windows\System32\drivers\etc\hosts`, start Apache in XAMPP, and set `APP_URL=http://mbsmp.local` in `.env`. Laravel ships `public/.htaccess`.

### 3.4 Subscription automation
Expired subscriptions are enforced on every request by the `business.active` middleware, and can also be processed in the background:
```powershell
C:\xampp\php\php.exe artisan subscriptions:check        # expire due businesses + notify
C:\xampp\php\php.exe artisan schedule:work              # scheduler (hourly check)
```
For production, register a Windows Task Scheduler task running `php artisan schedule:run` every minute (or `subscriptions:check` hourly).

---

## 4. Development Credentials (seeded)

| Role | Name | Login (email or username) | Password |
|---|---|---|---|
| Super Admin | Platform Super Admin | `superadmin@mbsmp.test` / `superadmin` | `SuperAdmin@123` |
| Business A Admin | ApplicationConnect Center | `admin@applicationconnect.test` / `accadmin` | `Admin@12345` |
| Business A Staff | David Mushi (Staff role) | `staff@applicationconnect.test` / `accstaff` | `Staff@12345` |
| Business A Senior Staff | Grace Kimaro (Senior Staff role) | `senior@applicationconnect.test` / `accsenior` | `Senior@12345` |
| Business B Admin | AutoCare Garage & Car Hire | `admin@autocare.test` / `autocareadmin` | `Admin@12345` |
| Business B Staff | Rehema Said (Staff role) | `staff@autocare.test` / `autocarestaff` | `Staff@12345` |
| Business C Admin (expired sample) | Lakeside Events & Catering | `admin@lakeside.test` / `lakesideadmin` | `Admin@12345` |

**Public websites (no login needed):**
- Business A: `/applicationconnect-center` — seeded requests: `ACC-2026-00001` (phone `+255712345678`, completed + delivered file), `ACC-2026-00002`, `ACC-2026-00003`.
- Business B: `/autocare-garage-car-hire` — seeded request `ACG-2026-00001` (phone `+255762111222`).
- Business C (expired): `/lakeside-events-catering` — shows the unavailable page; data is preserved.
- Track a request: `/{slug}/track` (reference + phone).
- Sample public form links are listed in **Admin → Form Builder**.

> Reference numbers include the current year, so on a later date the seeded examples show the year in which the database was seeded (e.g. `ACC-2027-00001`).

---

## 5. Development Phases Checklist (all implemented)

| Phase | Scope | Status |
|---|---|---|
| 1 | Laravel install, DB config, auth (login/remember/logout, forgot & reset password, throttling), migrations, seeders, layouts, base services | ✅ |
| 2 | Super Admin: dashboard, business registration + admin account, activate/suspend/extend/reactivate, subscription history, settings, reports, tickets, logs | ✅ |
| 3 | Business Admin: dashboard, profile/settings, branding (draft/preview/publish), staff management, roles & permissions | ✅ |
| 4 | Dynamic categories (unlimited nesting, drag reorder, toggles, icons/images, safe soft delete), services CRUD + form link | ✅ |
| 5 | Dynamic Form Builder: drag-drop sections/fields, 18 field types, options/settings, conditional logic, preview, publish/unpublish, duplicate, templates, availability dates | ✅ |
| 6 | Public websites (Home/About/Services/Categories/Category/Service/Contact), dynamic form rendering, uploads, signature, reference numbers, tracking + authorized downloads | ✅ |
| 7 | Job management: assignment, progress statuses, internal notes, completed-work uploads, delivery authorization, delivered marking | ✅ |
| 8 | Payments (manual record/confirm/refund/fail), expenses + categories, finance dashboard, P&L, outstanding, filters | ✅ |
| 9 | Internal notifications (+ mail channel + WhatsApp stub), reports with Chart.js, CSV/XLSX/PDF export, activity logs | ✅ |
| 10 | Security hardening, tenant isolation, mobile-responsive layouts, dark mode, PHPUnit feature tests, live smoke scripts, documentation | ✅ |
| 11 | Mobile API v1 (Sanctum): auth, dashboard, requests/status/assign/notes/upload/download, finance summary + ledgers + record income/expense, customers, notifications, super-admin businesses; Android app (icon, splash, login, role dashboards, EN/SW, native notifications, downloads) → **installable debug APK** | ✅ |
| 12 | Hosting assessment (InfinityFree, checked 2026-12-28), production env template, shared-host package script (`.htaccess` rewrite, vendor `--no-dev`, SQL dump, <1 MB classmap), HTTP cron fallback, deployment + backup guides, APK production rebuild command | ✅ |

---

## 6. Project Map (key files)

```
app/
  Console/Commands/CheckSubscriptions.php      # php artisan subscriptions:check
  Http/Controllers/Auth/                       # login, forgot/reset password, change password
  Http/Controllers/AccountController.php, NotificationController.php
  Http/Controllers/SuperAdmin/                 # platform console (8 controllers)
  Http/Controllers/Business/                   # tenant workspace (20 controllers)
  Http/Controllers/PublicSite/                 # public site, dynamic forms, tracking
  Http/Middleware/EnsureRole, EnsurePermission, EnsureBusinessActive, EnsurePasswordChanged
  Models/                                      # 30+ Eloquent models + Concerns/BelongsToBusiness
  Services/
    FormEngine.php            # dynamic validation, conditional logic, submission pipeline, schema sync
    SubscriptionService.php   # register business, expire, extend, suspend/activate, starter roles
    PaymentService.php        # payment status machine + job payment sync
    FinanceService.php, ReportService.php, ActivityLogger.php, NotificationService.php,
    ReferenceNumberService.php, FileService.php, CategoryTree.php, SitePresenter.php
  Support/FormFieldTypes.php, Permissions.php  # field-type registry, permission catalog
  Mail/NotificationMail.php
database/
  migrations/ (11 files)     # users, platform, RBAC, catalog, form builder, requests/jobs, finance, system
  seeders/                   # Permission, Platform (super admin + templates), Business A/B/C + helper
public/
  css/app.css, js/app.js, js/form-render.js, js/form-builder.js, vendor/* (local bootstrap, icons, chart.js)
resources/views/
  layouts/{app,guest,public}.blade.php, partials/flash.blade.php
  auth/, account/, notifications/, errors/
  SuperAdmin/..., Business/..., public/... (incl. public/partials/form-fields.blade.php)
routes/web.php               # 159 routes (public, auth, super-admin, admin, tenant sites)
tests/Feature/ (7 authored suites = 37 feature tests, + scaffold example test) + tests/Unit + tests/smoke/*.ps1
docs/                        # DATABASE.md, TESTING.md, DEPLOYMENT.md
```

---

## 7. Key Architecture Notes

- **Tenant isolation**: every business-owned model uses the `BelongsToBusiness` trait — a global Eloquent scope filters all queries by `auth()->user()->business_id` for business users and auto-fills `business_id` on create. Controllers add explicit `abort_unless($model->business_id === $user->business_id, 404)` checks, and cross-tenant foreign keys are blocked with `Rule::exists(...)->where('business_id', ...)`. Route-model binding therefore returns 404 for other tenants’ IDs.
- **Subscriptions**: `businesses.subscription_expires_at` + `status` + `business_subscriptions` history. `EnsureBusinessActive` runs `SubscriptionService::syncStatus()` on every admin request; public controllers sync silently and render an unavailable page. Expired businesses keep all data and are reactivated by Super Admin extend/reactivate.
- **Dynamic forms**: definition stored in `forms`, `form_sections`, `form_fields`, `form_field_options`, `form_conditions`, `form_templates`. `FormEngine` builds server-side validation rules from field settings + evaluates conditional visibility on submitted values, renders via the shared Blade partial (`public/partials/form-fields.blade.php`) and a matching JS engine (`public/js/form-render.js`). The builder (`public/js/form-builder.js`) edits a schema in the browser and saves atomically with `FormEngine::syncSchema()`.
- **Payments**: each payment record has `amount_payable` / `amount_paid` / status. `PaymentService::syncJob()` recomputes the job’s `payment_status` from confirmed payments vs the job price, and moves a job to **Payment Confirmed** when fully paid. Real gateways (mobile money, cards) are intentionally **not** integrated yet — the service layer is the single place to add them. Confirming a payment can also be gated by the `payments.confirm` permission.
- **Deliveries**: completed-work files are stored privately and are only downloadable from the tracking page when the job has `delivery_authorized = true` **or** is fully paid, and the file is marked `customer_visible`. Access requires a verified tracking session (reference + matching phone).
- **Notifications**: `NotificationService` writes in-app notifications and fans out to optional channels: `mail` (Laravel mailer — `MAIL_MAILER=log` locally, see `storage/logs/laravel.log`) and `whatsapp` (logged stub to plug Meta Cloud API / Twilio later).
- **Dark mode**: Bootstrap 5.3 `data-bs-theme` toggle stored in `localStorage`; works across admin, auth and public layouts.
- **Finance engine**: `FinanceService` holds all daily-ledger math — `incomeQuery/incomeLedger` (posted income transactions), `operatingExpenseQuery/operatingExpenses` (posted expenses, excludes stock), `stockPurchaseQuery/stockPurchasesTotal/stockPurchasesPaid`, `openingBalance()` (latest manual `cash_openings` row on/before the date plus movements from that date up to the day before), `cashbook()` and `financialReport()`. Accounting profit = revenue − operating expenses; stock purchases are inventory (shown separately, never automatic COGS); cash movement = revenue − (operating expenses + stock purchases paid). Every mutation is wrapped in `DB::transaction` and writes `financial_audit_logs` via `FinancialAuditLog::record()`.
- **Localization**: `App\Support\Locale` (SUPPORTED = en, sw; `normalize()` accepts sw-TZ/kiswahili etc.), `SetLocale` middleware in the `web` group resolves user `locale` → session `locale` → `locale` cookie. `HasLocalizedContent::localized('name')` returns `<field>_<locale>` when present and falls back to the base column. Add a language by adding a code to `Locale::SUPPORTED`, creating `lang/{code}` files and `*_{code}` columns (or reuse JSON columns) — no hardcoded text in the finance views or layouts.

---

## 8. Testing

See **[docs/TESTING.md](docs/TESTING.md)** for details. Quick commands (with the server running for smoke scripts):
```powershell
cd "F:\stationary system"
C:\xampp\php\php.exe artisan test                        # 66 tests (PHPUnit; uses mbsmp_test DB) — 10 feature suites
powershell -File tests\smoke\smoke.ps1                     # page-level smoke (server on :8010)
powershell -File tests\smoke\workflow.ps1                  # public submit → track → builder save → publish
powershell -File tests\smoke\extra-pages.ps1               # edit screens, notifications dropdown, support flow
powershell -File tests\smoke\finance-locale.ps1           # finance pages/income/reversal/exports + EN/SW switch smoke
powershell -File tests\smoke\api.ps1                       # mobile API: 32 checks (auth, requests, finance, staff, isolation, super admin)
powershell -File scripts\android\build-apk.ps1            # sync www → assets, gradlew assembleDebug → android-app/dist/mbsmp-mobile-debug.apk
powershell -File scripts\package-deploy.ps1               # shared-hosting zip → dist/mbsmp-deploy-<timestamp>.zip
```

---

## 9. Database & Deployment Docs

- **[docs/DATABASE.md](docs/DATABASE.md)** — all tables, columns, relationships, indexes, soft deletes and tenancy.
- **[docs/DEPLOYMENT.md](docs/DEPLOYMENT.md)** — XAMPP/Apache setup, production checklist, **InfinityFree/shared-hosting assessment + step-by-step deploy (§6–§9)**, web-cron fallback, Android production rebuild (§10), backups (§11), extending payments/WhatsApp.
- **[docs/API.md](docs/API.md)** — mobile API v1 reference (auth, tenant rules, endpoints, permissions, errors, cron fallback).
- **[android-app/README.md](android-app/README.md)** — Android project layout, build commands, signed release instructions, install steps, API config.

---

## 10. Mobile App, API & Deployment Deliverables (Phases 11–12)

| Deliverable | Where | Notes |
|---|---|---|
| Mobile REST API | `routes/api.php`, `app/Http/Controllers/Api/*` | 34 endpoints under `/api/v1`; Sanctum tokens; tenant from token user; permissions via `api.permission`; suspended/expired business blocked with structured codes; docs in `docs/API.md`. |
| Android app source | `android-app/` | `www/` (SPA: `app.js`, `api.js`, `i18n.js`, `config.js`, `css/app.css`), `android/` Gradle project + `MainActivity.java` (WebView + bridge: authenticated DownloadManager downloads, system notifications channel, toast, vibrate, share, file chooser for uploads, back-button hook). Icons generated from `assets-src/icon-1024.jpg` by `scripts/android/make-icons.php` (adaptive + legacy mipmaps, splash logo, in-app logo). |
| Installable APK | `android-app/dist/mbsmp-mobile-debug.apk` | Debug-signed (v2), 0.57 MB, package `com.mbsmp.mobile`, minSdk 24 / target 34. Built by `scripts/android/build-apk.ps1`; toolchain (`setup-toolchain.ps1`) downloads JDK 17 + Android SDK 34 + Gradle 8.7 locally. |
| Release flow | `android-app/README.md` | keystore creation, signingConfig block, `assembleRelease` + `apksigner`, install instructions. |
| Production env template | `.env.production.example` | production flags, file drivers, SMTP placeholders, `CRON_TOKEN`. |
| Shared-hosting package | `scripts/package-deploy.ps1` → `dist/mbsmp-deploy-*.zip` | root `.htaccess` rewrite into `public/`, `vendor` installed `--no-dev` with non-optimized classmap (~6 KB, InfinityFree rejects PHP files > 1 MB), SQL dump for phpMyAdmin, `.env.production.example`, `DEPLOY-README.txt`. |
| Web-cron fallback | `GET /cron/run?token=<CRON_TOKEN>` (`CronController`) | Runs `subscriptions:check` over HTTP for hosts without CLI cron; 404 when `CRON_TOKEN` empty, 403 on wrong token. |
| Hosting assessment | `docs/DEPLOYMENT.md` §6 | InfinityFree free plan facts (checked 2026-12-28): PHP 7.4–8.5, MySQL 8.4/MariaDB 11.4, 5 GB disk, free SSL, no SSH/Composer/artisan, no CLI cron, no symlinks, 1 MB PHP-file limit; verdict: usable for free staging/demo with the package above; low-cost host/VPS recommended for SMTP, cron and heavier load. |

Screenshots of the built app (captured from the bundled SPA in headless Chromium): `docs/screenshots/` — home, request detail, finance, staff home, super-admin dashboard, businesses, more.

### Quick start (Android + deploy)

```powershell
cd "F:\stationary system"
# 1) rebuild the APK (first run downloads the toolchain automatically)
powershell -ExecutionPolicy Bypass -File scripts\android\build-apk.ps1
#    → android-app/dist/mbsmp-mobile-debug.apk   (install on a phone; default API http://192.168.1.123:8010/api/v1)
# 2) production APK pointing at a hosted HTTPS API
powershell -ExecutionPolicy Bypass -File scripts\android\build-apk.ps1 -ApiBase "https://your-domain/api/v1"
# 3) shared-hosting package
powershell -ExecutionPolicy Bypass -File scripts\package-deploy.ps1
#    → dist/mbsmp-deploy-<timestamp>.zip  (follow docs/DEPLOYMENT.md §7)
```

---

## 11. Known Scope Boundaries (honest notes)

- Payment processing is **manual recording only**; no gateway is connected or claimed.
- Email notifications use Laravel’s mailer; locally the `log` mailer is configured (no paid third-party API required). Configure SMTP in `.env` for real delivery.
- WhatsApp notifications are an architecture hook (log placeholder), not a live integration.
- Laravel 9 is used because XAMPP here runs PHP 8.0.30; upgrading PHP to 8.1+ allows Laravel 10/11 later (composer.json can be bumped).
- Customer accounts are intentionally absent — tracking uses reference number + phone verification.
- Financial module scope: the income ledger is the source of service revenue for the cashbook/reports (confirmed job `payments` remain their own module and feed the legacy `/admin/finance` P/L and outstanding-balance figures). Cashbook filters reduce totals to matching transactions; the opening balance is always the unfiltered carry-forward base.
- Stock purchases are recorded as inventory purchases; no COGS/inventory valuation is calculated automatically (the schema is prepared for a future inventory module).
- Translations: navigation, auth/account screens, the full finance module, public website nav/tracking/form-rendering and validation/auth messages are translated in both languages. Remaining legacy admin screens (e.g. form builder labels, super-admin pages, older settings pages) still show English interface text; dynamic content and all new finance screens are fully bilingual.
- Android scope: the app covers login, role dashboards, requests (search/filter/detail/status/assign/notes/upload/download), finance summary/cashbook/ledgers/record income+expense, customers, notifications and super-admin business actions. Form Builder, category/service management, branding editor, roles and reports export remain web-only. In-app notifications poll every 45 s while the app is open; background push (FCM) is not configured.
- Android verification: APK built and verified (badging, contents, v2 signature) and the bundled SPA was driven end-to-end in headless Chromium against the live API; **no physical phone or Android emulator was available on this PC**, so on-device install was not performed here.
- Hosting: **live production deployment on Render (free plan)** — https://mbsmp-demo.onrender.com (HTTPS, Docker, SQLite). No demo mode: the public demo pages, banners and sample accounts were removed in the production release. Free-plan limits: instance spins down after 15 min idle (first request after sleep takes ~30–60 s; a GitHub Actions keep-alive workflow pings every 10 min), ephemeral disk (a redeploy starts a fresh production seed — back up/download important data or move to a paid instance with persistent disk for permanent storage), shared 0.1 CPU / 512 MB RAM, Render free monthly instance-hours cap. Real e-mail (OTP delivery) needs SMTP env vars; with `MAIL_MAILER=log` all outgoing codes are readable at Super Admin → Email Log (`/super-admin/mail-log`). Details: `docs/PRODUCTION.md`.
- Testing: PHPUnit covers auth, tenant isolation, forms/builder, finance, localization, API, account security and production delivery (`tests/Feature/ProductionDeliveryTest.php`: demo pages gone, production seeder cleanup, forced owner password change, Super Admin email log, APK download); live HTTPS smoke script `node tests/smoke/production.mjs https://mbsmp-demo.onrender.com` — **76 passed, 0 failed**; headless Edge mobile (390x844) + desktop (1366x900) checks: no overflow, no demo text.

## 13. Account security, OTP recovery, user management and production setup

- **Password recovery OTP** — `/forgot-password` emails a 6-digit code (Laravel Mail, configurable SMTP; local `log` + `email_logs` delivery tracking). Codes are bcrypt-hashed, expire in 5 minutes, are single-use, burn after 5 wrong attempts, previous codes are invalidated on resend, resend cooldown 60 s + max 5/hour, and responses never reveal whether an email exists. A confirmation email is sent after every successful reset/change.
- **Change password while signed in** — Account Settings (all roles) requires the current password, enforces strong passwords (8+, upper, lower, number), revokes other web sessions and API tokens, logs the event and sends a confirmation email.
- **Super Admin → Users & Accounts** (`/super-admin/users`) — search by name/username/email/business/role, filter active/blocked/suspended/disabled/role/business, view username, email, role, business, created, last login, status and account management history. Passwords are hashed and **never displayed**; Super Admin can block/suspend (reason required), unblock, deactivate (confirmation required, records preserved) and initiate a secure password reset link (optional force change at next login).
- **Account Settings** — profile, username, email, status, last login, password change, OTP recovery trigger, logout-other-sessions, recent activity and security history.
- **Email notifications** — password reset OTP, admin reset link, password changed, account blocked/unblocked/suspended/deactivated/restored — recorded in `email_logs` with sent/logged/failed status.
- **Android** — login blocked message + forgot-password OTP flow using `/api/v1/auth/forgot-password`, `/verify-otp`, `/reset-password`.
- **Production first boot** — `Database\Seeders\ProductionSeeder` runs automatically when `APP_ENV=production`: it deletes every sample account/request/job/payment/finance record/log, drops the sample business (Lakeside), promotes ApplicationConnect Center and AutoCare Garage & Car Hire to real active businesses with a 1-year subscription (their categories, subcategories, services, forms and expense categories are kept), and creates the owner Super Admin from `OWNER_EMAIL`, `OWNER_USERNAME`, `OWNER_PASSWORD` env vars with `must_change_password` so the first login must set a new password. Idempotent — safe to run again.
- **Email log** — Super Admin → Email Log (`/super-admin/mail-log`) lists outgoing security/account e-mails (OTP codes included) so password recovery works while `MAIL_MAILER=log`; set SMTP env vars for real inbox delivery.
- **Demo mode removed** — `/demo`, demo quick logins, the DEMO MODE banner/badge, Demo Environment nav/reset page and `DemoService` are gone; the legacy `is_demo` columns and `DemoGuard` stay inert for database compatibility.
- **Android APK download** — the built APK is published at `public/downloads/mbsmp-android.apk` and served at `/download/android` (linked from the landing page footer and login page).
- **Docker/Render deployment** — `Dockerfile`, `docker/entrypoint.sh`, `render.yaml`: PHP 8.2 Apache + SQLite (auto-migrate + production seed on first boot), HTTPS via platform proxy (TrustProxies), Render web service **https://mbsmp-demo.onrender.com**, keep-alive GitHub Actions workflow (`.github/workflows/keepalive.yml`) for a warm 24/7 instance.
- **Tests** — `tests/Feature/AccountSecurityTest.php` (13) and `tests/Feature/ProductionDeliveryTest.php` (7) cover account security (incl. Super Admin viewing/changing every account password) + the production handover.
