# Milestone 2 team integration

The integration starts at `8fce8225b481`. Angular uses the same-origin proxy and
canonical Sanctum session for profiles, payroll, finance, memberships and
billing. MySQL holds these modules' records.

| Source | Reuse in place | Port and reconcile | Deferred |
| --- | --- | --- | --- |
| Feature base `8fce8225b481` | Laravel 12, PHP 8.3 lock, user migration/model, session routes, memberships, billing, FinanceEvents | Register teammate interceptors alongside the session-expiry interceptor | Account listing, role editing, account deletion |
| Boody (Abdelrahman), [PR #17](https://github.com/abdullah-hassib/FitMarket/pull/17), `6898bed` | Profile and payroll Laravel controllers, migrations, seeder and tests already present | Profile form and API client, payroll page and API client, server report download, error normalization and feedback, updated specs | Browser demo and toggle code, duplicate scaffold and user migration |
| Omar, [PR #18](https://github.com/abdullah-hassib/FitMarket/pull/18), `51a2f45` | Finance controller, middleware, migration, provider and tests already present | Finance store, dashboard, charts and reporting tests, LogRocket configuration and three metrics | FinanceSession bridge, PHP 8.4 lock and scaffold, live dashboard and case-study evidence |
| Kuwaity (Mohamed), `feature/shop` / PR #9 and existing shop follow-ups | Existing storefront, draft cart, checkout and admin screens | Server-backed catalog, inventory, demo checkout, owner-scoped receipts, and trusted Shop income | Staff attribution and account-synced carts |

GitHub's fetched branches and pull request heads contained the legacy Shop
work. A newer Shop backend was unavailable. The follow-up implements it on
the integration branch using the existing shop UI. It does not import old
browser stock or orders. The browser cart is a draft of product IDs and
quantities. Laravel validates it, locks products, computes prices and
discounts in cents, and stores the receipt and trusted Shop income in one
transaction. The API accepts fictional method codes and uses a per-buyer
checkout key for retries. Admin inventory changes require the server role.
Updates based on stale stock are rejected. Order history is scoped to its owner.

Profile details belong to `user_profiles`. Editing the profile name or email
does not change the account's sign-in identity. Payroll presents a preview based
on API inputs and exports the server report with the server's saved rate.
Self-service orders do not establish staff commission attribution.
Payroll expense posting still requires a finalized disbursement policy.
Membership income and refunds flow to Training, and positive order totals
flow to Shop once per paid order. Fully discounted orders produce no income.

The three telemetry events are `fm_route_load`, `fm_api_request`, and
`fm_finance_save`. Local measurement and diagnostics are available with
external capture disabled by default. An approved demo environment can
set `enabled` in `public/telemetry-config.json`. The [7 December case study](OMAR_M2_PERFORMANCE_EVIDENCE.md)
includes live dashboard measurements and replay evidence.
To exercise the local diagnostics, open the finance page, navigate away and
back, and save a manual expense in a disposable demo database. The diagnostics
panel reports route loads, API results, and finance-save latency. To verify
shop reconciliation, buy a discounted product as a trainee, sign in as an
accountant, and compare the receipt total with the Shop income entry.

The release smoke workflow exercises Chrome against the production Angular
build and a disposable Laravel SQLite database. It verifies actual sign-in,
CSRF and role enforcement, checkout replay, refund reconciliation, and the
three local metrics. Its screenshots are local-app evidence. The live
LogRocket dashboard still requires authenticated project access.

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

For current verification, evidence and the submission checklist, see the [final handoff](M2_FINAL_HANDOFF.md).
