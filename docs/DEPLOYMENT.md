# MBSMP Deployment Guide

The application runs locally under XAMPP today and is structured for a standard Laravel deployment when moving to a server.

## 1. Local XAMPP Deployment (Windows)

1. **Copy the project** (e.g. `C:\xampp\htdocs\mbsmp` or keep `F:\stationary system`).
2. **Enable PHP extensions** in `C:\xampp\php\php.ini`:
   `extension=pdo_mysql`, `extension=mysqli`, `extension=mbstring`, `extension=openssl`, `extension=fileinfo`, `extension=zip`, `extension=gd`.
3. **Start MySQL** in XAMPP Control Panel. Create DB:
   `C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE mbsmp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"`
4. **Configure `.env`**: `APP_URL`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `APP_KEY` (`php artisan key:generate`).
5. **Install + migrate**:
   ```powershell
   C:\xampp\php\php.exe composer.phar install --no-dev --optimize-autoloader --no-security-blocking
   C:\xampp\php\php.exe artisan migrate --seed --force
   ```
6. **Serve** with `php artisan serve --host=127.0.0.1 --port=8010` **or** configure an Apache vhost whose `DocumentRoot` is the project’s `public/` directory (example in README §3.3). Do **not** expose the project root — `.env`, `storage` and `vendor` must stay outside the web root.
7. **Scheduler**: create a Windows Task Scheduler task running every 5 minutes:
   `C:\xampp\php\php.exe "F:\stationary system\artisan" schedule:run`
   (registers `subscriptions:check` hourly). Even without it, expired subscriptions are enforced on each request by middleware.
8. **Uploads**: PHP defaults (`upload_max_filesize = 2M`, `post_max_size = 8M`) are smaller than the app’s 5 MB per-file validation. Raise both in `php.ini` (e.g. `upload_max_filesize = 20M`, `post_max_size = 25M`) and restart Apache/PHP.
9. **Writable directories**: `storage/` and `bootstrap/cache/` must be writable by the web server user.

## 2. Production Checklist (Linux VPS / cPanel / shared host with PHP ≥ 8.0.2)

- Web root → `public/` only; HTTPS enabled (set `SESSION_SECURE_COOKIE=true`, `APP_URL=https://…`).
- `.env`: `APP_ENV=production`, `APP_DEBUG=false`, real DB credentials, `LOG_LEVEL=warning`.
- `php artisan config:cache && php artisan route:cache && php artisan view:cache`.
- Storage permissions: `chown -R www-data:www-data storage bootstrap/cache`.
- Cron: `* * * * * cd /path && php artisan schedule:run >> /dev/null 2>&1`.
- Mail: configure SMTP (`MAIL_MAILER=smtp`, host/port/user/pass) so notification “mail” channel delivers real email. Locally `MAIL_MAILER=log` writes mails to `storage/logs/laravel.log`.
- Queue (optional): notification mails are sent synchronously; switch `QUEUE_CONNECTION` to database/redis and a worker if volume grows.
- Backups: schedule `mysqldump` for the database **and** copy `storage/app/private` (customer uploads, signatures, completed work). `public/uploads` holds branding/category/service images uploaded by admins.
- Private files are never symlinked to `public/`; downloads are streamed by controllers after authorization checks. If you use an object store later, swap the `local` disk in `FileService`.

## 3. Environment Variables of Note

| Key | Purpose |
|---|---|
| `APP_URL` | Base URL used in links/emails (e.g. http://127.0.0.1:8010) |
| `DB_*` | MySQL connection (XAMPP defaults: root / empty password) |
| `MAIL_*` | Notification mail channel; `log` locally |
| `SESSION_DRIVER`, `CACHE_DRIVER`, `QUEUE_CONNECTION` | `file`/`file`/`sync` locally (no Redis/Memcached required) |
| `FILESYSTEM_DISK` | `local` — private disk at `storage/app` |

## 4. Extending Integrations (by design)

- **Payment gateways (mobile money / cards)**: add a gateway class in `app/Services` that creates a `Payment` (status `pending`) and a webhook/callback controller that calls `PaymentService::confirm($payment, $systemUser)` — job payment status, notifications, history and finance reports update automatically. Nothing currently claims a live gateway.
- **WhatsApp / SMS**: `NotificationService::notify()` accepts channel `whatsapp`; replace the log stub (search for `whatsapp-outbox`) with a Meta Cloud API / Twilio client. Already wired for subscription events; add the channel to other `notify*` calls as needed.
- **Email**: already active via Laravel Mail (`NotificationMail`); just configure SMTP.
- **Scheduled expiry notifications**: `SubscriptionService::expireDue()` notifies admins 7 days before expiry (deduplicated daily) and when expired.
- **New form field type**: add it to `App\Support\FormFieldTypes::TYPES`, add validation + submit handling in `FormEngine`, add markup in `public/partials/form-fields.blade.php`, `public/js/form-render.js` and the builder preview in `public/js/form-builder.js`.
- **Upgrading Laravel**: requires PHP ≥ 8.1 (8.2 for Laravel 11). Bump `composer.json` constraints and re-run the PHPUnit suite.

## 5. Troubleshooting

| Symptom | Fix |
|---|---|
| 419 “Session expired” | Refresh the page; for form posts ensure the `@csrf` token is present and `storage/` is writable |
| 500 with “could not find driver” | Enable `pdo_mysql`/`mysqli` in `php.ini` and restart |
| Large upload rejected | Raise `upload_max_filesize`/`post_max_size` in `php.ini` (see §1.8) |
| Styles/icons/charts missing | Ensure `public/vendor/` exists (bootstrap, bootstrap-icons, chartjs are bundled locally; no CDN needed) |
| Images not showing after upload | Check `public/uploads/` exists and is writable |
| Signature/Excel/PDF errors | Enable `extension=gd` and `extension=zip` in `php.ini` |
| Business shows blocked page | Subscription expired or business suspended — extend/activate it in the Super Admin console |


---

## 6. Free Hosting Assessment — InfinityFree (checked 2026-12-28)

InfinityFree's own site and knowledge base (article *"How to install a Laravel site on InfinityFree"*, updated 2026-06-07) were checked for this project. Their current free plan advertises **5 GB disk, unlimited bandwidth, PHP 7.4–8.5, MySQL 8.4 / MariaDB 11.4, free SSL, full `.htaccess` support** and FTP/online file manager access — no SSH and no CLI.

| Requirement | InfinityFree free hosting | Verdict for MBSMP |
|---|---|---|
| PHP ≥ 8.0.2 (Laravel 9) | PHP 7.4 – 8.5 selectable per account | **OK** — choose PHP 8.0/8.1/8.2 (8.0.30 is the dev version) |
| MySQL / MariaDB | MySQL 8.4 / MariaDB 11.4, 400 DBs, phpMyAdmin | **OK** — import `database/mbsmp-install.sql` via phpMyAdmin |
| Composer | No Composer/SSH on the server | **Workaround** — `vendor/` is built locally (`--no-dev`) and uploaded inside the zip |
| `artisan` on server (migrate / seed / optimize) | Cannot run | **Workaround** — SQL dump imported through phpMyAdmin; caches cleared before upload |
| Document root | Fixed to `htdocs/`, cannot point to `public/` | **Workaround** — root `.htaccess` rewrites everything into `public/` (bundled in the package) |
| Symlinks (`storage:link`) | Not supported | **Not needed** — private files are served by controllers; branding images live in `public/uploads`; `deploy/htdocs.htaccess` also maps `/storage/` if a public disk is added later |
| PHP file size | PHP files **over 1 MB are silently rejected** by the host | **Handled** — the package script disables the optimized classmap (`autoload_classmap.php` ≈ 6 KB) |
| Cron jobs | CLI cron disabled on free hosting (web/HTTP cron only) | **Fallback built in** — `GET /cron/run?token=<CRON_TOKEN>` triggered by cron-job.org (see §8) |
| Inodes / CPU / memory | Strict free-plan limits | **Fit check** — production package ≈ 7,100 files / ~13 MB zip (well under the 5 GB disk); no worker processes required (`QUEUE_CONNECTION=sync`) |
| Email / SMTP | Outbound mail is restricted on free plans | **Plan** — try your SMTP provider's port 587 settings; if blocked, keep `MAIL_MAILER=log` (in-app + Android notifications still work) or use the premium plan / another host for email |
| HTTPS | Free SSL certificates | **OK** — enable SSL, then set `APP_URL=https://…` and `SESSION_SECURE_COOKIE=true` |
| API for the Android app | HTTPS to any PHP endpoint | **OK** — same Laravel app serves `/api/v1` |
| Queue workers | Not available | **OK** — mail is sent synchronously (`sync`); a known trade-off documented in §2 |
| Browser security check | Free subdomains show an anti-bot JavaScript check once per visitor session | Acceptable for a demo; add your own domain (free) to avoid the interstitial, or use premium/paid hosting for production |

**Verdict:** InfinityFree is **usable for a free staging/demo deployment** of MBSMP with the package produced by `scripts/package-deploy.ps1` and the steps in §7. If you need SMTP email, queue workers, real cron, or higher CPU/inode limits for heavy traffic, use a low-cost host (iFastNet premium / Hostinger / a small cPanel plan) or a VPS — the same package works there with the document root set to `public/` and normal CLI cron. Nothing in the app's security or tenancy model has to be removed for InfinityFree.

---

## 7. Shared-Hosting Deployment (InfinityFree step by step)

1. **Build the package locally** (produces `dist/mbsmp-deploy-<timestamp>.zip`):
   ```powershell
   cd "F:\stationary system"
   powershell -ExecutionPolicy Bypass -File scripts\package-deploy.ps1
   ```
   It includes: app code, `vendor` installed with `--no-dev` (no PHPUnit), `public/` + Laravel's `public/.htaccess`,
   a root `.htaccess` (from `deploy/htdocs.htaccess`), `.env.production.example`,
   `database/mbsmp-install.sql` (schema + seed data) and `DEPLOY-README.txt`.
2. **Create the hosting account** and a MySQL database in the InfinityFree control panel; note the
   *MySQL hostname*, database name, username and password.
3. **Upload**: extract the zip and upload everything (including dot-files) into `htdocs/` using FTP
   (FileZilla) or the online File Manager. Final layout: `htdocs/.htaccess`, `htdocs/app`, `htdocs/public`,
   `htdocs/vendor`, `htdocs/.env`, …
   The root `.htaccess` rewrites every request to `public/$1`, so `/.env` or `/storage/logs/…`
   resolve to non-existent files inside `public/` and return 404.
4. **Configure** `htdocs/.env`: copy `.env.production.example` to `.env` and set:
   - `APP_KEY` — generate locally: `C:\xampp\php\php.exe artisan key:generate --show` — paste the whole `base64:…` value.
   - `APP_URL=https://your-domain` (or `http://` until SSL is on), `APP_DEBUG=false`, `APP_ENV=production`.
   - `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` from step 2.
   - `MAIL_*` (SMTP) and `CRON_TOKEN` (e.g. 40 random hex chars: `-join ((48..57)+(97..102) | Get-Random -Count 40 | % {[char]$_})`).
5. **Import the database**: phpMyAdmin → your database → *Import* → `database/mbsmp-install.sql` → Go.
6. **PHP settings**: select PHP 8.0–8.2 for the domain. The app validates uploads at 5 MB; if the panel
   allows `upload_max_filesize`/`post_max_size` overrides, set 20M/25M (not required for the demo).
7. **HTTPS**: InfinityFree → *SSL Certificates* → issue the free certificate for the subdomain/domain
   (or point a Cloudflare domain with Full SSL). Then set `APP_URL=https://…` and
   `SESSION_SECURE_COOKIE=true` in `.env`.
8. **Smoke test** in a browser:
   - `https://your-domain/` → landing page,
   - `https://your-domain/applicationconnect-center` → seeded public business site,
   - `https://your-domain/login` → sign in as `superadmin@mbsmp.test` / `SuperAdmin@123` and
     **change the seeded passwords** (Super Admin → account; Business Admin → Staff),
   - `https://your-domain/api/v1/meta` → JSON with statuses/methods.
9. **If you see HTTP 500**: delete the contents of `bootstrap/cache/` (keep the folder) and
   `storage/framework/views/*` — the host cannot run artisan, Laravel rebuilds them on the next request.
   The package script already ships those folders empty.

### Updating an existing install
Re-run `package-deploy.ps1`, upload `app/`, `config/`, `database/`, `lang/`, `public/`, `resources/`, `routes/`, `vendor/`
(keep the server `.env`, `storage/` and `bootstrap/cache`), import any new migration SQL. Schema changes
can be dumped locally with `php artisan schema:dump` or exported from phpMyAdmin.

---

## 8. Scheduler Without CLI Cron (web cron)

Free hosting has no command-line cron. The app exposes `GET /cron/run?token=<CRON_TOKEN>`
(`App\Http\Controllers\CronController`) which runs `artisan subscriptions:check` (expires
due subscriptions + sends expiry reminders).

1. Set `CRON_TOKEN` in `.env` on the server (the endpoint returns 404 when it is empty).
2. Create a free account at <https://cron-job.org> (or any uptime/web-cron service) and add a job:
   - URL: `https://your-domain/cron/run?token=<CRON_TOKEN>`
   - Schedule: every 15 minutes (hourly is enough for the 7-day expiry reminders).
3. The response is JSON: `{"ok":true,"ran_at":"…","command":"subscriptions:check","output":"…"}`.
4. Even without any cron, expired subscriptions are enforced on every request by
   `EnsureBusinessActive` / `EnsureApiBusinessActive`.

On a host with CLI cron (cPanel, VPS) use instead:
`* * * * * cd /path/to/app && /usr/local/bin/php artisan schedule:run >> /dev/null 2>&1`.

---

## 9. Email on Shared Hosting

- Preferred: `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT=587`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION=tls`.
  Free SMTP accounts: Brevo (300 mails/day), Mailtrap (testing), or your domain's mailbox.
- If the free host blocks outbound SMTP, keep `MAIL_MAILER=log` (mail content is written to
  `storage/logs/laravel.log`) — dashboard notifications and the Android app's system notifications
  continue to work; upgrade the plan or move hosts when real email is required.
- Every sent notification is recorded in the `notifications` table (delivery status shown in the
  Super Admin / notification screens), so a later SMTP switch needs no code change.

---

## 10. Android App Against the Hosted Backend

- Rebuild with the production HTTPS API URL:
  ```powershell
  powershell -ExecutionPolicy Bypass -File scripts\android\build-apk.ps1 -ApiBase "https://your-domain/api/v1"
  ```
- `usesCleartextTraffic="true"` is kept so local LAN HTTP testing still works; production traffic is
  HTTPS to `/api/v1` with Sanctum bearer tokens. No database credentials or API keys are embedded in
  the APK — only the API base URL (editable in-app under More → Server).
- Hand the APK to users (or publish it on the site / Play Console internal testing).
- Release signing: see `android-app/README.md` → "Signed release APK".
- API tokens are per-device (Sanctum personal access tokens, last 10 kept per user); signing out
  deletes the current token on the server.

---

## 11. Backup & Restore (production)

**Backup**
- Database: phpMyAdmin → *Export* → SQL (or `mysqldump --no-tablespaces --default-character-set=utf8mb4` locally).
- Files: download `storage/app/private` (customer uploads, signatures, completed work) and
  `public/uploads` (branding/category/service images). Keep `.env` in a password manager, not in Git.

**Restore**
1. Create an empty database, import the SQL dump.
2. Restore `storage/app/private` and `public/uploads`.
3. Put `.env` back (same `APP_KEY` — required to decrypt sessions); delete `bootstrap/cache/*.php`.

**Before any production move:** rotate the seeded demo passwords (superadmin, business admins,
staff) and set a unique `CRON_TOKEN`; never commit `.env` (it is excluded from the deploy zip).
