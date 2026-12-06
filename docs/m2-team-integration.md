# Milestone 2 team integration

The integration starts at `8fce8225b481`. Angular uses the same-origin proxy and
canonical Sanctum session for profiles, payroll, finance, memberships and
billing. MySQL holds these modules' records.

| Source | Reuse in place | Port and reconcile | Deferred |
| --- | --- | --- | --- |
| Feature base `8fce8225b481` | Laravel 12, PHP 8.3 lock, user migration/model, session routes, memberships, billing, FinanceEvents | Register teammate interceptors alongside the session-expiry interceptor | Account listing, role editing, account deletion |
| Abdelrahman, [PR #17](https://github.com/abdullah-hassib/FitMarket/pull/17), `6898bed` | Profile and payroll Laravel controllers, migrations, seeder and tests already present | Profile form and API client, payroll page and API client, server report download, error normalization and feedback, updated specs | Browser demo and toggle code, duplicate scaffold and user migration |
| Omar, [PR #18](https://github.com/abdullah-hassib/FitMarket/pull/18), `51a2f45` | Finance controller, middleware, migration, provider and tests already present | Finance store, dashboard, charts and reporting tests, LogRocket configuration and three metrics | FinanceSession bridge, PHP 8.4 lock and scaffold, live dashboard and case-study evidence |
| Boody, `feature/shop` / PR #9 and existing shop follow-ups | Legacy demo storefront and cart | Defer browser-only product administration at its guarded route | Milestone 2 product and inventory migrations/controllers, cart and order APIs, server-owned totals and checkout, ownership and stock transactions, trusted FinanceEvents hookup, attributed sales for payroll, tests |

GitHub's fetched branches and pull request heads contained the legacy Shop
work. A newer Shop backend was unavailable. Boody needs to publish the
Laravel and Angular handoff on an identifiable branch or PR. The remaining
demo shop uses browser storage for stock and orders and must be treated as
a demo. It feeds neither the finance dashboard nor the payroll API.

Profile details belong to `user_profiles`. Editing the profile name or email
does not change the account's sign-in identity. Payroll presents a preview based
on API inputs and exports the server report with the server's saved rate.
Payroll has no live Shop commissions or finance expense producer in this
integration. Membership income and refunds flow to Training exactly once.

The three telemetry events are `fm_route_load`, `fm_api_request`, and
`fm_finance_save`. Local measurement and diagnostics are available with
external capture disabled by default. An approved demo environment can
set `enabled` in `public/telemetry-config.json`. Dashboard ingestion and
case-study evidence still need verification in the LogRocket project.

## Local run (PowerShell)

From the repository root, open two terminals. Use an existing local
`backend/.env` configured for your intended MySQL database. For first-time setup,
`php prepare.php` creates the file only if absent. Run `php artisan key:generate`
only when its application key is missing.

```powershell
Set-Location backend
composer install
composer check-platform-reqs
php prepare.php
php artisan migrate
php artisan serve --host=127.0.0.1 --port=8000
```

In the second terminal at the repository root:

```powershell
npm.cmd ci
npm.cmd start
```

Open `http://localhost:4200`. Public registration creates trainees.
In a separate demo database, existing seeders can load sample staff records
and local-only role accounts. From `backend/` with that demo database configured:

```powershell
$env:FINANCE_DEMO_PASSWORD = Read-Host 'Fictional password (at least 12 characters)'
php artisan db:seed --class=FinanceDemoSeeder
php artisan db:seed --class=PayrollSeeder
Remove-Item Env:FINANCE_DEMO_PASSWORD
```

The seeded usernames are `finance-admin`, `finance-accountant`, and
`finance-trainee`. The payroll fixture adjustments are for November 2026.
