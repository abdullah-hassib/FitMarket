# FitMarket Milestone 2 release handoff

**Submission verdict: GitHub implementation merged; course submission still blocked pending evidence and delivery.** PR #19 was merged into `main` on 2026-12-06 at merge commit `611dec49e059`. Both GitHub Actions workflows passed at its reviewed source head `1664dee7b9c1`. Omar supplied a live LogRocket dashboard screenshot and measured metric counts on 7 December 2026; see [recorded evidence](OMAR_LOGROCKET_RESULTS_2026-12-07.md). The four university email addresses, Omar's conflicting official-name rendering, two-minute recording and final Drive submission link remain pending. The registered team is **W7OOSH ANGULAR**; names and IDs are included in `docs/M2_REPORT.html`.

## 1. What was already complete

One Laravel 12 backend with PHP 8.3, Angular 22, Laravel Sanctum and the canonical users migration supported registration, sessions, role-aware navigation, profiles, payroll, memberships, simulated invoices and refunds, server-backed shop checkout and departmental finance. The prior integration connected membership payments/refunds to Training and paid shop orders to Shop.

## 2. What changed in release preparation

- Laravel now supplies the default compact-display cookie at session bootstrap and preserves either valid browser preference.
- Added PHPUnit coverage for free-order accounting, receipt preservation after a product is deleted, and two buyers competing for the last unit.
- Expanded real Chrome smoke to cover UI registration, session restoration, checkout decline and approval through the cart, replay, profile and payroll, membership billing and finance reconciliation. Browser CI now seeds payroll and uploads genuine screenshots and local metric samples.
- Replaced Milestone 1 setup and smoke notes with current instructions. Added the official requirements matrix, report draft, demo timeline and handoff.

### Demo admin login

The running dev configuration pointed to local `fitmarket_dev`, where no `finance-admin` row existed. The existing finance demo seeder uses create-if-missing behavior. A real Angular login attempt through localhost confirmed a valid CSRF exchange, an HttpOnly session cookie, and Laravel's expected 401 for the unavailable account. The setup and reset flow was tested separately in disposable MariaDB with a successful Angular admin login, product-management access and logout.

From the repository root, run `php backend/artisan fitmarket:demo-admin` in interactive PowerShell. Supply a fictional password when prompted, then sign in at http://localhost:4200/login as `finance-admin`. The command allows only the reserved demo identity and checks the password with Laravel before saving the transaction. Your development database was left unchanged during verification.

## 3. Requirement status

| Status | Gate |
| --- | --- |
| PASS | Shared application, authentication, profile CRUD, module APIs, MySQL migrations, role and ownership controls, compact-display preference storage, simulated payments and finance reconciliation |
| PASS | Frontend production build and test runners, disposable SQLite/MariaDB backend suites, MariaDB locking tests, real Chrome smoke |
| PASS | Local samples for all three finance metrics, three-page PDF and genuine browser screenshots |
| PROVIDED | Omar supplied screenshot-backed LogRocket observations and CSV: route p95 267.2 ms (n=2); finance-save p95 1258.8 ms (n=1); API errors 0/10. Replay privacy validation and account access were not independently verified |
| BLOCKED | Confirm GIU emails and Omar's official full name; collect two-minute video and accessible Drive bundle recorded in the course sheet. A three-page PDF with supplied live chart evidence has been prepared separately for inclusion in the submission |
| NOT REQUIRED | Salesperson attribution for self-service orders, posting payroll previews as paid expenses, automatic membership refunds, admin account CRUD and subscription email |

See the [source-based requirements audit](M2_REQUIREMENTS.md).

## 4. Test results

| Command | Environment | Result |
| --- | --- | --- |
| `npm.cmd run test:vitest` | Windows, Node 24 | 115 passed |
| `npm.cmd test -- --no-watch --no-progress --browsers=ChromeHeadless` | Windows, Node 24, Chrome | 115 passed |
| `npm.cmd run build` | Production Angular build | Passed. Existing checkout stylesheet budget and LogRocket CommonJS warnings |
| `composer validate --strict`, `composer install`, `composer check-platform-reqs` | Windows, PHP 8.3.37 | Passed using the existing lockfile |
| `php artisan route:list` | Laravel 12 | 43 routes listed |
| `php artisan migrate --no-interaction` and `php artisan migrate:status` | Disposable SQLite and XAMPP MariaDB 10.11.19 | All eight migrations applied on the test databases |
| `composer test` | SQLite in memory | 52 passed, 492 assertions, 3 opt-in cases skipped |
| `composer test` | Disposable XAMPP MariaDB | 52 passed, 492 assertions, 3 opt-in cases skipped |
| `composer test -- --filter MembershipConcurrencyTest` with `RUN_MYSQL_MEMBERSHIP_CONCURRENCY=1` | Same disposable MariaDB, independent connections | 3 passed, 61 assertions. Subscription creation, billing settlement and last-unit checkout |
| `node scripts/visual-smoke.cjs` | Real Chrome, production Angular, isolated Laravel with fictional SQLite and MariaDB fixtures | Passed, including desktop 1440 px, tablet 768 px and mobile 390 px |

The session cookie regression initially omitted cookies from a Laravel JSON test request. The final test sends a normal first-party GET and passes in both suites. Chrome exercised profile edits and membership billing with browser API calls and checked their rendered results. Payroll generation used the browser API. Use the [browser checklist](final-smoke-checklist.md) for manual keyboard and layout checks across all pages. GitHub workflow conclusions are published on [PR #19](https://github.com/abdullah-hassib/FitMarket/pull/19/checks).

To rerun the races, create a disposable schema, set `APP_ENV=testing`, then set `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD` in a dedicated terminal. Confirm the selected database is disposable before enabling `RUN_MYSQL_MEMBERSHIP_CONCURRENCY=1`. The tests can drop tables.

## 5. Performance and LogRocket

The [local metric samples](release-evidence/local-finance-metrics.json) came from the production Angular browser walkthrough. One Budgets navigation measured 381.2 ms. One manual expense save plus report refresh measured 1422.3 ms. Six visible API samples had zero failures. This is a small, repeatable controlled observation. It provides neither a population percentile nor an improvement estimate.

External recording remains disabled in committed `public/telemetry-config.json`. Omar's 7 December evidence bundle contains screenshots and measurements from a live LogRocket dashboard for the FitMarket project. It reports n=2 route p95 267.2 ms, n=1 finance-save p95 1258.8 ms and n=10 requests with 0% observed failures. The PDF with these results was generated for the team submission; playback privacy masking and project account access remain to be confirmed.

1. Use an isolated demo deployment with fictional accounts. Enable capture only there. Verify a replay masks text, images and inputs and that network headers and bodies and console capture remain disabled.
2. Warm up the SDK. Create charts for `fm_route_load` p95 value by route group, `fm_api_request` error rate as 100 × mean value, and successful `fm_finance_save` p95 value with a separate failure count.
3. Repeat 10 navigations and 10 manual expense saves. Record build, time window, sample counts and measured values. Trigger one controlled backend outage and verify that the UI and request metrics show a failure, then recover.
4. Capture genuine populated dashboard charts, add the dashboard link and evidence to the report, and turn external capture off in the demo environment when done.

See [Omar's metric definitions and case-study procedure](OMAR_M2_HANDOFF.md#performance-monitoring).

## 6. Three-page report

[Open the verified three-page PDF](../output/pdf/FitMarket-M2-Report.pdf) or the [editable source](M2_REPORT.html). The PDF uses genuine release screenshots and identifies missing submission details. Team name **W7OOSH ANGULAR**, all four full names and GIU IDs are populated from the Milestone 1 report. Supply each member's GIU email. Add the live LogRocket findings, then print to PDF in Chrome using A4 with browser headers and footers off. Confirm the resulting export still has three pages.

## 7. Demo

[Timed two-minute script and fixture checklist](M2_DEMO.md). Recording and sharing are pending. Use a fresh browser profile and fictional data.

## 8. Security and privacy

Laravel uses a single user model and session, password hashing, throttling, rotation and CSRF for state-changing requests. Protected APIs enforce role and ownership. Checkout accepts simulated methods, computes totals and stock updates in the database, and posts a stable ledger source. The compact preference cookie contains a single binary display choice. See [storage and security](storage-choices.md). Tests and screenshots used disposable schemas and fictional data.

## 9. Windows startup

Start XAMPP MySQL. For a new install, create the intended empty database. Open a terminal at the repo root.

```powershell
Set-Location backend
composer install
composer check-platform-reqs
php prepare.php
# Open backend/.env locally and configure the intended database.
# Run php artisan key:generate only if APP_KEY is missing.
php artisan migrate
php artisan migrate:status
php artisan serve --host=127.0.0.1 --port=8000
```

Run the frontend in another terminal from the root.

```powershell
npm.cmd ci
npm.cmd start
```

Open http://localhost:4200. Use `localhost:4200` in `SANCTUM_STATEFUL_DOMAINS` and set `SESSION_SECURE_COOKIE=false` on local HTTP. For HTTPS use secure cookies and a same-origin proxy. Preserve existing `backend/.env` values. See the [backend guide](../backend/README.md) and [fictional demo seed setup](m2-team-integration.md#local-run-powershell).

## 10. GitHub merge outcome

PR #19 is **merged into `main`** at `611dec49e059`, following passing build/test and browser CI checks on `1664dee7b9c1`. No formal PR review was recorded; the user requested GitHub finalization. The merged source remains distinct from the still-incomplete course delivery (live LogRocket screenshots, team emails, PDF finalization, video, Drive sharing and GIU registration-sheet submission).

## 11. Course submission

1. Fill the team details, review the final three-page PDF and export the two-minute video.
2. Export the merged `main` commit's runnable source with `git archive --format=zip --output=FitMarket-M2-source.zip HEAD`. Upload the source ZIP, reviewed PDF and video to the team Drive folder.
3. Verify the link in a signed-out window and paste it into the GIU registration sheet by **December 12, 2026**.

## 12. Known limitations

No live LogRocket access was available during the initial release preparation; Omar subsequently supplied dashboard screenshots and counts dated 7 December 2026. Payroll previews and reports do not finalize disbursement. Self-service orders provide no employee commission attribution. Account CRUD is deferred. Membership refunds are separate eligible manual simulations under the existing team policy.

## 13. Team ownership and decisions

| Member | Scope |
| --- | --- |
| Hassib | Shared backend, authentication, memberships, billing and integration |
| Boody (Abdelrahman) | Profiles, payroll, feedback and QA |
| Kuwaity (Mohamed) | Sports Shop |
| Omar | Finance, budgets and performance |

Future commission attribution, finalized payroll posting and changes to the manual refund policy require a team decision if adopted.

## 14. Supplied Omar LogRocket evidence (7 December 2026)

See [Omar's source-based results and limitations](OMAR_LOGROCKET_RESULTS_2026-12-07.md). The team-supplied PDF and ZIP demonstrate three dashboard charts, the relevant small event counts, and a persisted fictional finance expense. Updated 3-page submission PDF has been generated outside GitHub with the actual dashboard image; this repository's HTML report contains the verified numeric results and dashboard URLs. Ensure the final Drive bundle includes that PDF and supporting evidence. Only one matching session was observed, which does not establish representative percentile performance.

**Identity discrepancy to resolve:** Omar's supplied report header says **Omar Taha**. The team's earlier registered-name reference lists **Omar Abdelhady**. Confirm the correct official GIU name before submitting; no silent substitution was made.
