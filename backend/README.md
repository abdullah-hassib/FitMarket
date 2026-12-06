# FitMarket shared Laravel backend

This directory provides the shared Laravel 12 API for the Angular app. The bootstrap
registers Sanctum's stateful API middleware and uses the Eloquent `User` model
with the `web` session guard. The profile, payroll, and finance routes already
use `auth:sanctum`. Registration and session endpoints use the same web guard.
Angular uses that session for sign-in state and navigation.

## Local setup

Use PHP 8.3, Composer 2, and a local MySQL database. Enable PDO MySQL and the
extensions checked by Composer. Enable PDO SQLite for the default test suite.
Run these commands from `backend/`:

```powershell
composer install
composer check-platform-reqs
php prepare.php
```

`prepare.php` creates the Laravel runtime directories and copies the example
configuration only when a local `.env` is absent. Set the local connection
details in that file and create the corresponding empty MySQL database. On a
new local environment, generate an application key once:

```powershell
php artisan key:generate
php artisan migrate
php artisan migrate:status
php artisan route:list
php artisan serve --host=127.0.0.1 --port=8000
```

Keep existing application keys and database settings on established
installations. Keep local `.env` files out of Git. Use one hostname for the SPA
and API during browser testing. From the repository root, run `npm.cmd start`
and open `http://localhost:4200`. The Angular development proxy forwards
`/api` and `/sanctum` to Laravel on `127.0.0.1:8000`. Include the browser origin's host and port in
`SANCTUM_STATEFUL_DOMAINS`. Use `SESSION_SECURE_COOKIE=false` for HTTP local
development and `SESSION_SECURE_COOKIE=true` for HTTPS. The session cookie is
HttpOnly. Angular reads the separate `XSRF-TOKEN` cookie to set the CSRF header.

The Composer lock targets PHP 8.3.0 so dependency resolution on a newer PHP
version still respects the team's minimum runtime. Use the checked-in lock for
normal installs. Verify any deliberate lock change with
`composer validate --strict` and `composer check-platform-reqs`.

## Migration order

| Order | Migration | Tables |
| --- | --- | --- |
| 1 | `2026_11_27_000001_create_users_table.php` | `users` |
| 2 | `2026_11_27_000002_create_user_profiles_table.php` | `user_profiles` |
| 3 | `2026_11_27_000003_create_payroll_tables.php` | Staff profiles, adjustments, runs and records |
| 4 | `2026_12_01_000001_create_finance_tables.php` | `departments`, `budget_entries` |
| 5 | `2026_12_05_000001_create_membership_plans_table.php` | `membership_plans`, including the three catalog plans |
| 6 | `2026_12_05_000002_create_membership_subscriptions_table.php` | `membership_subscriptions` |
| 7 | `2026_12_05_000003_create_membership_billing_tables.php` | `membership_invoices`, `membership_payments`, `membership_refunds` |
| 8 | `2026_12_06_000001_create_shop_tables.php` | `shop_products`, `shop_orders` |

The canonical users migration retains the finance schema and migration name.
The shared model retains password hashing, the profile relationship, and
payroll's role helpers. The supported roles are `admin`, `accountant`, and
`trainee`, the schema default. Payroll's standalone schema used a 32-character
role column, which can store all three roles. If a teammate database already
applied the same users migration name, inspect the current schema and
migration status on a disposable copy. Apply any required schema changes
through a new forward migration.

## Registration and sessions

| Request | Contract |
| --- | --- |
| `GET /sanctum/csrf-cookie` | Returns `204` and initializes CSRF and session cookies. |
| `POST /api/register` | Accepts `username`, `name`, `email`, and `password`. Requires a password of at least 12 characters and at most 72 bytes. Returns `201` with the new trainee. Registration leaves sign-in to the session endpoint. |
| `POST /api/session` | Accepts `username` and `password`. Returns `200` and rotates the session ID on success, or `401` for incorrect credentials. |
| `GET /api/session` | Returns `200` with the current user or `{"user":null}`. |
| `DELETE /api/session` | Returns `200` with `{"message":"Signed out."}`, invalidates the session, and rotates the CSRF token. |

Registration, login, and session lookup return only the account's own `id`,
`username`, `name`, `email`, and `role`. Registration always assigns `trainee`. Invalid
fields and duplicate usernames or emails return `422`. Login allows six
requests per minute for each username and IP pair and 30 per minute per IP.
Registration allows 10 requests per minute per IP. Requests over a limit
return `429`.

Initialize CSRF before sending writes. Send the session cookie and the
URL-decoded `XSRF-TOKEN` value as the `X-XSRF-TOKEN` header. Keep the latest
cookies after login and logout. Writes without a valid token return `419`.
For protected API calls, send `Accept: application/json` and a first-party
origin or referrer listed in Sanctum's stateful domains. The server checks
finance and payroll roles and profile ownership on protected requests.

Angular restores the account from `GET /api/session` on startup, and route
guards wait for that request. Browser demo accounts and their stored session
IDs are obsolete. Admin account listing, role edits, and deletion are deferred
until there are server endpoints. Demo memberships, fees, sales, and payroll
data still need their domain integrations. Test them in a fresh browser
profile to avoid collisions between legacy demo IDs and database user IDs.

## Module integration

- Finance retains the `/api/finance/*` contract, CLI event ingestion, and the
  finance provider. The shared `/api/session` endpoints preserve the finance
  client's session contract.
- Profile and payroll routes are loaded by `routes/api.php` from
  `routes/profiles-payroll.php` with their existing methods, paths, and access
  rules. Agree on which account fields profile edits may update before
  enabling the profile UI. Payroll's sales data still needs the shop handoff.
- Membership plans, subscriptions, and membership billing are implemented
  in this app. See [Memberships](../docs/memberships.md) for cancellation,
  simulated payment, manual refund, and finance reconciliation rules.
  Register module route groups through `routes/api.php` and use
  `auth:sanctum` plus domain-level role or ownership checks as appropriate.
  Coordinate trusted ledger events with finance before wiring new producers.
- The optional `FinanceDemoSeeder` and `PayrollSeeder` are for local demo
  databases. The finance seeder requires a fictional `FINANCE_DEMO_PASSWORD`.

## Backend verification

Run `composer test` from `backend/`. It uses in-memory SQLite by default.
For a MySQL test run, explicitly set `DB_CONNECTION=mysql` and the connection
variables for a separate disposable test database before running it.
`RefreshDatabase` can drop tables in the configured test database. The suite
includes authentication, finance session compatibility, payroll, and profiles.
