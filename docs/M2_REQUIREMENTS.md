# Milestone 2 requirements audit

Source: GIU ICS 511 Web Programming, Winter 2026, *Course Project – Milestone 2*, three pages (local file `Web prog milestone 2.pdf`). The submission deadline is **December 12, 2026**, Cairo. The brief requires the original team and project idea, use of Laravel, Angular and LogRocket, and continuation of the Milestone 1 application.

| Verified requirement | Owner / module | Implementation | Test or evidence | Status / action |
| --- | --- | --- | --- | --- |
| Laravel backend and MySQL migrations, including a user table | Hassib / foundation | `backend/composer.json`, `backend/database/migrations` | Composer and isolated database checks | Implemented |
| REST profile and application CRUD | Boody (Abdelrahman) / profiles and payroll, other domain owners | `backend/routes/api.php`, `profiles-payroll.php` | Profile, payroll, shop, memberships, billing and finance feature tests | Implemented |
| Accounts, credentials and permission-aware navigation | Hassib / auth | `SessionController`, `core/auth`, Laravel role and ownership checks | Authentication, integrated sessions and browser smoke | Implemented |
| Initialize Milestone 1 cookies on the server | Hassib / session bootstrap | `GET /api/session` supplies the default display preference, plus Laravel session and CSRF cookies | Authentication cookie regression | Implemented |
| Deliberate client/server storage and security explanation | Team | [Storage model](storage-choices.md) and [three-page report](../output/pdf/FitMarket-M2-Report.pdf) | Artifact review | Implemented |
| Server feedback and unit/integration quality checks | Boody (Abdelrahman) / QA, team | `core/http`, application feedback, Vitest, Karma, PHPUnit, Chrome workflow | [Final handoff](M2_FINAL_HANDOFF.md) | Implemented |
| Three Angular performance metrics, LogRocket dashboards and case study | Omar / performance | `core/performance`, `public/telemetry-config.json` | Local route, API-error and finance-save measurements | Blocked for live evidence until a project member verifies ingestion and captures dashboards |
| Three-page report with team name, member names/IDs/emails, project idea, design, storage, screenshots and testing | Team | [Three-page report](../output/pdf/FitMarket-M2-Report.pdf) | Genuine browser images and tests | Partially implemented. Complete team identity fields and add live performance evidence and re-export the PDF |
| Runnable source and two-minute demo | Team | Repo, [demo plan](M2_DEMO.md) | Build and browser smoke | Partially implemented. Record and export the demo |
| Accessible Drive bundle linked in the project registration sheet | Team submitter | Course delivery instructions | Anonymous-access verification by submitter | Blocked pending final artifacts and submission |
| Server-side session feature and justification | Hassib / session | Laravel session guard and storage notes | Login, refresh, logout tests | Optional bonus implemented for login session |
| Subscription email confirmation | Hassib / billing | `MembershipConfirmed` mailable, post-payment notification in `MembershipBillingController` and default log mailer | `MembershipBillingTest` verifies successful, declined and replay payments | Optional bonus implemented; local log transport, SMTP opt-in |

The brief does not explicitly mandate salesperson-attributed commissions, posting a payroll draft as a finance expense, automatic refunds, or administrator account listing/role editing/deletion. Full admin account management was nevertheless added as an optional enhancement with server-side authorization and historical-record safeguards. Profile CRUD is a separate, verified requirement. The existing admin account placeholder remains guarded and describes the unavailable operations. No undisclosed commission attribution or automatic expense posting was added. The documented opt-in manual full demo refund is a project policy for team confirmation, not a course requirement.
