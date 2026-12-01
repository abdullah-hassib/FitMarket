# Finance backend

Requires PHP 8.4+, Composer 2, MySQL 8.4 and the PDO MySQL, mbstring, XML, OpenSSL and fileinfo extensions. The committed lock file targets PHP 8.4. This is a Laravel 12 application; do not copy its dependency files over a teammate's Laravel 11 application.

From this directory:

```sh
composer install
php prepare.php
php artisan key:generate
```

Create an empty local `fitmarket` MySQL database and a local database user. Edit `.env` with those credentials. Set `FINANCE_DEMO_PASSWORD` to a fictional password with at least 12 characters. Then:

```sh
php artisan migrate
php artisan db:seed --class=FinanceDemoSeeder
php artisan finance:ingest examples/finance-events.json
php artisan serve --host=127.0.0.1 --port=8000
```

From the repository root, run `npm ci` and `npm start`. Open `http://localhost:4200/budgets`. The development proxy forwards `/api` and `/sanctum` to Laravel; use one hostname consistently. Sign in with `finance-accountant` or `finance-admin` and your demo password. `finance-trainee` must not see records. The legacy Angular demo login does not grant server access.

`prepare.php` creates runtime folders on a fresh clone and copies `.env.example` only if `.env` does not exist. Never commit `.env`, use real payment information, or seed demo users in production. Existing demo users keep their password when the seeder runs again.

## Tests

```sh
php vendor/phpunit/phpunit/phpunit
```

This uses an isolated in-memory SQLite database. For MySQL, use a separate empty `fitmarket_test` database and export `DB_CONNECTION=mysql`, `DB_DATABASE=fitmarket_test` and the other connection settings before running the same command. **RefreshDatabase clears test tables. Never point it at a database you need to keep.** CI exercises both engines.

Verification on December 1: PHP lint passes. Omar ran PHPUnit in his own PowerShell because the restricted app process could not read the bootstrap file: **8 tests, 93 assertions passed** against SQLite, after fixing the logout guard. Omar also ran the same suite against the disposable MySQL instance on port 3307: **8 tests, 93 assertions passed**. CI must still pass on GitHub before merge.

## Session bridge

`GET /sanctum/csrf-cookie` sets the CSRF cookie. Angular sends the matching XSRF header on same-origin mutations. `POST /api/session` accepts username/password, rotates the session and returns a limited user object. `GET /api/session` restores it; `DELETE /api/session` invalidates it. All finance routes additionally require Sanctum authentication and the server-side `admin` or `accountant` role. There is no public role-assignment or financial-event endpoint.

This bridge is deliberately small. Coordinate its replacement with Hassib's shared server authentication; reuse the shared User table and session once merged. The pending payroll branch has a Laravel 11 scaffold and a users migration with the same filename. Reconcile those shared files with the team before merging, rather than applying both scaffolds or running duplicate users migrations.

See `../docs/OMAR_M2_HANDOFF.md` for API shapes, financial-event ownership, measurement definitions and evaluation steps.
