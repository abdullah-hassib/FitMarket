# Omar — Milestone 2 handoff

This is the original PR #18 handoff. For the shared session, PHP version,
and local setup of the integration branch, see [the team integration matrix](m2-team-integration.md).

## What changed

The budgets page now reads persisted records and totals from Laravel instead of combining localStorage snapshots. Training, Shop and Events keep the existing charts and responsive layout. An accountant or admin can add, edit and delete manual records, filter by department/date/month, and page through transactions. Totals cover the full filtered dataset, not just the visible page. Automatic entries cannot be edited or deleted through the dashboard.

The server stores amounts as integer cents. Income adds to the balance; expenses and refunds subtract. Forms and API requests reject invalid dates, empty descriptions, nonpositive amounts, amounts over EGP 100,000,000 and more than two decimal places. Manual Shop income is blocked because paid orders own it. Loading, empty, expired-session and server-error states are separate.

## Ownership and merge notes

- Branch: `feature/m2-finance-performance`, based on main `3262bdc`.
- No changes to `app.routes.ts`, navbar, shared models or teammates' shop/payroll feature files.
- `app.config.ts` adds HttpClient, a metrics interceptor and a nonblocking initializer; merge these with any teammate additions rather than replacing their providers.
- `/budgets` stays on its existing route. Its guard allows the sign-in screen. Server middleware, not the browser's demo role, protects every finance operation.
- The Laravel scaffold and session bridge need review with Hassib. The pending payroll branch uses Laravel 11, whereas this lock file uses Laravel 12 / PHP 8.4. Choose one shared application; do not combine framework dependency files blindly. Keep one User model and one users migration. Port FinanceAccess, the finance migrations/controller/service/event/provider and routes into the agreed backend if necessary.
- BudgetStore no longer imports SalesService, StudentFeesService or localStorage data. Old pure M1 conversion helpers remain for compatibility tests but do not feed M2 totals.

## API contract

All `/api/finance/*` endpoints require an authenticated `admin` or `accountant`. Responses are JSON. Statuses: 401 no session, 403 wrong role, 404 absent record, 409 immutable automatic record/conflicting source event, 419 expired CSRF/session, 422 validation, 429 login throttling.

| Method | Path | Purpose |
| --- | --- | --- |
| GET | `/api/finance/departments` | The three departments |
| GET | `/api/finance/entries` | Date descending, 50 rows/page |
| GET | `/api/finance/entries/{id}` | One record |
| POST | `/api/finance/entries` | Add manual record |
| PUT | `/api/finance/entries/{id}` | Replace manual fields |
| DELETE | `/api/finance/entries/{id}` | Delete manual record |
| GET | `/api/finance/summary` | Department and overall totals |

Filters: `department=Training|Shop|Events`, `from=YYYY-MM-DD`, `to=YYYY-MM-DD`, `month=YYYY-MM`, and `page` on entries. Date bounds are inclusive; filters intersect. Omit department for all departments. A valid empty summary returns zero values; an error must not be presented as a zero balance.

Example write body:

```json
{"department":"Events","type":"expense","amount":"10.20","date":"2026-12-01","description":"Venue hire","category":"event"}
```

Manual categories: operations, equipment, event, other. Do not send source or created_by: the server assigns them. A record response contains `id` (string), department, type, amount (numeric EGP), category, source, date, description, createdAt and updatedAt. List responses use Laravel pagination (`data`, `total`, `current_page`, `last_page`). Summary shape:

```json
{"data":[{"department":"Events","income":0,"expenses":10.2,"balance":-10.2}],"totals":{"income":0,"expenses":10.2,"balance":-10.2},"filters":{"department":"Events"}}
```

## Connecting orders, memberships and payroll

Only trusted server modules call `FinanceEvents::record()` or dispatch `FinancialTransactionPosted`. This is not a browser HTTP endpoint. Call the listener synchronously within the same database transaction as the paid/refunded/processed source record, so a failure rolls both changes back. For external asynchronous producers, use a durable outbox with retries; the current branch does not implement an outbox.

```php
DB::transaction(function () use ($order) {
    // Verify the server-owned order total and mark it paid here.
    event(new FinancialTransactionPosted([
        'source' => 'order',
        'sourceId' => (string) $order->id,
        'kind' => 'payment',
        'amount' => '100.00', // replace with the verified net order total
        'date' => '2026-12-01', // server-owned accounting date
    ]));
});
```

| Producer | Stable source ID | Kind / department |
| --- | --- | --- |
| Paid order | Order ID, once per economic payment | payment / Shop |
| Paid membership | Paid invoice ID | payment / Training |
| Refund | Refund ID plus originalId of payment | refund / original source's department |
| Processed payroll | Payroll run ID + staff ID | payroll / explicit department |

Amounts are positive decimal strings with at most two decimal places. IDs allow letters, numbers, underscore, dot, colon and hyphen, up to 120 characters. Replaying the same `(source, sourceId)` with the same canonical payload returns the original record. A different payload for that ID is rejected. Database uniqueness and a department-row lock serialize retries and refunds. Refunds require an existing payment, cannot predate it and cannot exceed the remaining refundable total. Never record both a payment and its invoice as separate income; use the same stable economic ID. Never import localStorage SaleRecords on top of these events.

`backend/examples/finance-events.json` is fictional. Import it twice: there must still be four automatic rows, income 150, expenses 45, balance 105. Shop balance is 75; Training is 30; Events is 0. Actual teammate source controllers are not connected yet: their owners must add the hook after agreeing on the shared backend. The service and listener are implemented; live source integration is a team dependency.

## Performance monitoring

Project: [FitMarket LogRocket](https://app.logrocket.com/5u9pk9/fitmarket/settings/setup). The public app ID is `5u9pk9/fitmarket`; it is not a secret API token. `public/telemetry-config.json` can disable recording and the local diagnostics panel. LogRocket is lazy-loaded and initialization failures never block navigation.

| Event | Meaning | Dashboard calculation |
| --- | --- | --- |
| fm_route_load | NavigationStart to NavigationEnd plus two animation frames, milliseconds | p95(value), grouped by route group |
| fm_api_request | Completed API request: value 0 success or 1 failure | 100 × average(value); request-weighted error percentage |
| fm_finance_save | Validated save submission through API write and report refresh, milliseconds | p95(value), filter failed=0; separate failure count |

Route time is a client navigation measurement, not full page load or API completion. Canceled navigation/requests are excluded. API failures include network and non-success HTTP responses. Invalid forms are excluded from save timing. Failed refreshes count as failed save interactions even if the write succeeded; refresh before retrying to avoid duplicate manual entries. Local diagnostics retain only the last 100 samples; request counters cover the current page lifetime. Events emitted before LogRocket finishes loading are local only, so warm up before measuring.

Text, inputs and images are masked. Network bodies/headers and console capture are disabled; IP capture is disabled; routes are grouped and query strings removed. No name/email identification is sent. Custom properties are limited to numeric value, route/API group and a failure flag. Use only fictional data while evaluating.

### Live dashboard setup and case study — pending evidence

SDK configuration is complete. Live dashboards and delivered events have **not** been verified. In LogRocket, create three metric charts using the event/property definitions above, save them to an “Omar M2 — Finance performance” dashboard, and retain its URL. If the account plan does not support property aggregation, record that limit instead of claiming the chart exists.

Reproducible case study:

1. Start Laravel and Angular, sign in as finance-accountant, wait for telemetry initialization and clear browser developer-tools network throttling.
2. Perform 10 home-to-budgets navigations and 10 manual expense saves using fictional data. Record route/save p95 and API error percentage from the same time window. Screenshot the visible charts and sample counts.
3. Stop the local backend, click refresh once, then restart it and retry. Confirm an error state (not zero totals), an API failure event and successful recovery. This is a controlled outage demonstration, not a measured performance improvement.
4. Repeat with the same browser, build and sample size under a documented slow network profile. Compare the values, explain why route and data-load timing differ, and identify which operations dominate save latency.
5. Verify masked text in a replay. Save dashboard screenshots only after real data appears. Do not substitute local diagnostics screenshots for LogRocket evidence.

No baseline, percentile, performance gain or dashboard screenshot is invented in this handoff.

## Checks and evaluation walkthrough

Verified locally: production Angular build; 107 Vitest tests across 33 files. Tests cover finance HTTP requests, server-role gating, stale requests, reports, page interactions, money/date rules and telemetry privacy. Existing checkout stylesheet budget and lazy LogRocket CommonJS warnings remain. Native ChromeHeadless could not start in this workstation; the existing CI runs the Karma suite. Omar ran the backend suite in his own PowerShell after the restricted app could not start it: 8 tests and 93 assertions passed on SQLite, including the fixed logout guard. Omar repeated the suite against MySQL 8.4: 8 tests and 93 assertions passed. The new workflow checks both databases again on GitHub; those CI results remain pending publication.

Evaluation sequence: explain why the server owns balances; demonstrate denied trainee access; create/edit/delete an Events expense; reload and show persistence; use a month filter; import the fixture twice and show no duplicates; show the refund calculation; show validation errors and an outage/retry; show real LogRocket charts and explain their formulas. The project brief's three-page report and two-minute video are team deliverables: this document supplies Omar's contribution and evidence checklist, not a claim that the team's submission is finished.

Screenshots to capture: desktop report, mobile report at 390px, field validation, trainee denial, automatic-row edit restriction, successful MySQL CI run, three populated LogRocket charts, and a masked replay. Record build/commit and observation time with the evidence. Keep credentials out of screenshots.
