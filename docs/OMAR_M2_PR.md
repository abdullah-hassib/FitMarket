Replace browser-only budgets with authenticated Laravel finance records and server-side totals. Accountants and admins can manage manual records and filter reports by department, month or date range. Trusted order, membership, refund and payroll events use stable IDs to prevent double counting; automatic records are read-only in the dashboard.

Adds masked LogRocket events for route timing, API error rate and finance-save latency, plus API/setup documentation, fictional fixtures and MySQL CI.

Validation: Angular production build and 107 Vitest tests passed again after final dependency-lock cleanup. Backend SQLite and MySQL suites both passed in Omar's PowerShell: 8 tests, 93 assertions each. PHP lint passes. GitHub CI passed for the original implementation on 1 December. See the [LogRocket case study](docs/logrocket/Omar-Taha-LogRocket.pdf) and [screenshots](docs/logrocket/).

Please review the shared-backend integration before merge: this scaffold uses Laravel 12 / PHP 8.4; the pending payroll branch uses Laravel 11. Reconcile the User model, users migration and session bridge with Hassib. Teammate payment/payroll controllers still need to dispatch the documented event. This PR should stay a draft until those decisions and verification are complete.
