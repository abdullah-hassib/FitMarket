# FitMarket — Milestone 2 integration plan (working draft)

> Historical planning document. See the [final handoff](M2_FINAL_HANDOFF.md) for current release status.

**Due:** 2026-12-12. **Scope:** existing Angular FitMarket + Laravel REST API + MySQL migrations + cookie-based authentication + LogRocket + tests, report and demo.

This document is the integration checklist; it does **not** claim that unfinished code or live tests have passed.

## Team ownership (previously agreed)
- **Hassib:** shared Laravel/MySQL backend foundation; server authentication and role authorization; Angular auth integration; memberships, fees, invoices, cancellation and refunds; integration smoke tests.
- **Abdelrahman Mohamed:** payroll calculations/report API, profile CRUD, frontend profile wiring, feedback/error handling, QA, report/demo coordination.
- **Omar Abdelhady:** department budget and finance API, Angular charts, LogRocket three metrics and case-study evidence.
- **Mohamed Abdullah (Boody):** shop catalog/inventory, cart/order/checkout API and frontend integration, stock consistency and purchase tests.

The owner reports Omar and Boody's assigned work complete, but **completion is not the same as merged and integration-tested**. Check evidence before marking features final.

## GitHub handoffs at kickoff
- `main`: Milestone 1 Angular only (commit `3262bdc`).
- PR #17 `feature/m2-payroll-profiles-qa`: open (Laravel 11 / PHP ^8.2; profile/payroll migrations/routes).
- PR #18 `feature/m2-finance-performance`: draft (Laravel 12 / PHP ^8.4; finance tables/session bridge/LogRocket).
- Boody's Milestone 2 backend deliverables were not yet located in the visible GitHub branches/PRs during the kickoff audit.
- **Do not merge the two full Laravel scaffolds as-is:** they overlap on `backend/composer.json`, `backend/routes/api.php`, `backend/app/Models/User.php`, and the users migration. Reconcile first.

## Recommended shared backend contract — review before implementation

1. **One Laravel project, one composer.lock, one users table.** Recommend Laravel 12 on PHP 8.3+ to match Hassib's installed PHP 8.3.37; Laravel 12 supports PHP >=8.2, but Omar's current `composer.json` and lock insist on 8.4 and require dependency/lock reconciliation.
2. **One user identity and role set:** `admin`, `accountant`, `trainee`. Roles must be granted and checked on the server, never taken from user-supplied signup fields.
3. **SPA authentication:** Laravel Sanctum session cookie, `GET /sanctum/csrf-cookie` before login, protected auth endpoints; server handles signup/login/logout/session restore. No client-stored password hashes or auth token in localStorage. Angular uses credentials and server session for identity.
4. **Separate modules, same app:** group `/api/profiles`, `/api/payroll`, `/api/finance`, `/api/products`, `/api/orders`, `/api/memberships`, `/api/invoices` under the shared auth and authorization contract. Each team contributes routes/controllers/migrations without overwriting shared bootstrap and user model.
5. **Server remains source of truth:** membership status, issued invoices, payment simulation, refunds, sales, stock and finance events must be durable MySQL records. Store client-only preferences or transient UI state in sessionStorage/localStorage as justified in report; initialize required cookies on server.
6. **No duplicate financial effects:** unique payment/invoice/event identifiers, database transactions around payment and stock changes, and a documented event contract with Omar to populate finance totals.
7. **Verification before merge:** clean composer install, migration on a disposable MySQL DB, PHPUnit feature tests, Angular build and tests, authenticated and unauthorized browser smoke flows. No real card details or real payment processing.

## Proposed endpoint ownership (contracts, not yet implemented)
- **Hassib:** `POST /api/register`; `POST /api/login`; `POST /api/logout`; `GET /api/me`; `GET /api/membership-plans`; `POST/GET /api/memberships`; `POST /api/memberships/{id}/cancel`; `GET /api/invoices`; `POST /api/invoices/{id}/pay` (fictional/demo flow); refund action with authorization and audit record.
- **Abdelrahman:** existing PR #17 profile and payroll routes, adapted to shared auth and User model.
- **Omar:** existing PR #18 finance routes, shared auth session and event IDs, dashboard/metrics integration.
- **Boody:** shop order/product endpoints once branch/PR is available.

Path names above are design proposals: preserve teammate consumer contracts or intentionally adapt callers before implementation.

## Execution order
1. Reconcile common Laravel scaffold, `composer.lock`, users migration/model, routes and Sanctum session bridge.
2. Build and test shared server signup/login/logout/me and role protections; connect existing Angular Auth service.
3. Persist membership plans/subscriptions and invoices; implement demo payment/cancellation/refunds with idempotency and finance events.
4. Integrate payroll/profiles, finance/LogRocket, shop/orders with smoke tests and repair clashes.
5. Collect Postman/PHPUnit/Angular and real dashboard evidence, write 3-page report, capture screenshots, record 2-minute demo, submit shared Drive link by Dec 12.

## Required quality gates
- Basic user/profile CRUD and application CRUD via Laravel REST endpoints.
- 401 unauthenticated, 403 wrong role, 422 malformed input, 404 missing records.
- Server sets session cookie; client sends appropriate CSRF header; logout invalidates session.
- New trainee cannot assign themselves administrator privileges.
- No duplicate invoice, membership, refund or sale on repeated request.
- Three LogRocket frontend metrics, dashboards and demonstrable case study.
- Data-storage/privacy/security explanation plus unit and integration tests.
- Report (3 pages), executable source, screenshots, 2-minute video, accessible Drive deliverables.

**Never commit `.env`, actual user data, API keys or credential-bearing screenshots.**
