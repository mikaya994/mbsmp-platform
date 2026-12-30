# Public Demo & 24/7 Live Hosting

## Live URL
- Public HTTPS URL: **https://mbsmp-demo.onrender.com/** (demo landing page: https://mbsmp-demo.onrender.com/demo)
- Login page: https://mbsmp-demo.onrender.com/login
- Hosting: Render free Docker web service `mbsmp-demo` (Oregon, auto-deploy from `mikaya994/mbsmp-platform` main), health check `/login`, HTTPS managed by Render, `APP_URL` env set.
- Demo email inbox (OTP codes): `/demo/inbox`
- API base: `/api/v1` (see `docs/API.md`)

## Demo accounts (capabilities)
| Role | Username | Password | Scope |
|---|---|---|---|
| Super Admin | `demosuper` | `Demo@2026` | Platform dashboard, businesses, subscriptions, reports, tickets, users & accounts, Demo Environment/reset. Platform settings read-only; only demo tenants visible. |
| Business Admin | `accadmin` | `Admin@12345` | Own business (ApplicationConnect Center) only: requests, jobs, customers, payments, income/expenses/cashbook, reports, catalog, builder, staff, roles, branding. Settings read-only; delete blocked. Second demo business: `autocareadmin` / `Admin@12345`. |
| Staff | `accstaff` | `Staff@12345` | Own business only, assigned requests/jobs and permitted finance actions. No staff/role/settings/platform admin. |

## How demo safety works
- `DEMO_MODE=true` env adds the DEMO MODE banner to every layout and enables `/demo`, quick logins, `/demo/inbox`.
- Demo users (`users.is_demo` / `businesses.is_demo`) are blocked by `DemoGuard` from every DELETE request and from `admin.settings.update` / `superadmin.settings.update`.
- Demo Super Admin queries/route bindings are restricted to demo businesses & demo users (non-demo returns 404; dashboard/report stats are filtered).
- Reset Demo Data (`POST /super-admin/demo/reset`, Super Admin only, confirm=RESET) hard-rebuilds only demo tenants via seeders (ApplicationConnect, AutoCare, Lakeside) and leaves any non-demo records untouched.
- Tenant records remain isolated by `BelongsToBusiness`; passwords are bcrypt hashes and never rendered.

## Hosting architecture
- `Dockerfile`: `php:8.2-apache` + pdo_sqlite, gd, zip, mbstring; Composer `--no-dev`; docroot `public/`; Apache rewrite.
- `docker/entrypoint.sh`: binds Apache to `$PORT`, ensures SQLite + writable storage, auto `migrate:fresh --seed` on first boot (full demo dataset), migrations otherwise, then `apache2-foreground`.
- Render free web service (Docker) + HTTPS + `/login` health check. SQLite and storage are ephemeral on the free plan (data resets on redeploy; use Reset Demo Data at any time). Free instances spin down after 15 min idle unless kept warm by the included GitHub Actions cron workflow; first request after sleep ~30–60 s.
- Local XAMPP/MySQL remains supported (`.env` unchanged); the SQLite path only applies when `DB_CONNECTION=sqlite`.
