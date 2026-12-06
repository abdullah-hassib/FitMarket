# FitMarket Milestone 2 — Finance and LogRocket evidence pack

**Status (2026-12-06):** Finance implementation and local performance instrumentation are complete. Live LogRocket dashboard ingestion and screenshot evidence have **not** been verified and are required before calling Omar's performance deliverable finished.

**Code reference:** `integration/m2-final`; base audited before this document: `542ac8a90595`. Existing instrumentation: `src/app/core/performance/performance-metrics.ts`, `metrics.interceptor.ts`, and `public/telemetry-config.json`. Existing finance implementation: `backend/app/Http/Controllers/FinanceController.php`, `backend/app/Services/FinanceEvents.php`, `src/app/features/budgets/`.

## 1. Completed and verified

- Finance is persisted through Laravel, not browser-only budgets. Training membership payments/refunds and paid Shop orders post server-owned ledger events once; manual budget entries require appropriate roles.
- Frontend emits three local custom event types: `fm_route_load`, `fm_api_request`, `fm_finance_save`.
- The release handoff reports Angular and Laravel tests and browser smoke passing; the latest GitHub Actions workflows at `542ac8a90595` succeeded.
- Local Chrome/MariaDB run captured genuine screenshots and raw samples in `docs/release-evidence/`. These **are not** screenshots from the LogRocket dashboard.

## 2. Metric definitions and dashboard recipe

| Event | Recorded properties | Dashboard view | Interpretation |
| --- | --- | --- | --- |
| `fm_route_load` | `value` elapsed milliseconds; `group` route; `failed` | p95 of numeric `value`, grouped by `group`, scoped to a stated time window | Angular client navigation to rendered post-navigation frames, **not** a full page load |
| `fm_api_request` | `value` 0 success / 1 failure; `group` API group; `failed` | Error percentage = 100 × mean(`value`); display request sample count | Completed client API calls; include a controlled failure to establish that failures are detected |
| `fm_finance_save` | `value` elapsed milliseconds; `group=finance`; `failed` | p95(`value`) filtered to `failed=0`; separate failure count | Save submission **plus report refresh**, not database-only write latency |

If the LogRocket plan lacks numeric-property aggregation, record the product limitation, show verified custom events, and calculate supported statistics from actual exported data rather than fabricating charts.

## 3. Existing local observation — NOT live LogRocket evidence

The last verified release handoff records one **Budgets route navigation at 381.2 ms**, one **manual expense save and refresh at 1422.3 ms**, and **six visible API events with zero failures**, using a production Angular browser walkthrough and disposable MariaDB fixture. These are illustrative, tiny-sample observations. They do **not** support a p95, population error rate, before/after performance improvement, or claims about live dashboard delivery. Source: `docs/M2_FINAL_HANDOFF.md` and `docs/release-evidence/local-finance-metrics.json`.

**Case-study text based on verified local data:** “We instrumented client navigation duration, completed API request outcomes and the finance save-and-refresh interaction. In one controlled Chrome/MariaDB demo, the Budgets navigation took 381.2 ms and a manual expense plus refresh took 1422.3 ms; all six observed API requests completed without recorded failure. The finance save measurement includes refreshing the report, which helps explain why it can exceed a route navigation measurement. This run establishes that instrumentation is functional, not that the application achieves a statistically representative latency or improvement target. A larger, timestamped LogRocket sample is required for the final case-study statistics.”

## 4. Safe live LogRocket verification (requires authorized project access)

The public app ID configured in the repository is `5u9pk9/fitmarket`. **Do not assume the current account has access to that app; verify in its settings first.** External capture is disabled by default. Use only a disposable fictional demo database and accounts. Do not commit an enabled telemetry configuration.

1. Confirm correct project and consent, inspect `privacyOptions`: DOM text, inputs and images masked; network and console capture disabled; IP not captured; URLs grouped without query strings. In a **test replay**, verify that private details are genuinely hidden.
2. In the demo environment only, temporarily set `public/telemetry-config.json`'s `enabled` to `true`, preserve the correct `appId`, and restart/reload Angular. Once loaded, confirm LogRocket initialization and a new session in the target project. Do not include personal info or any real card/password in the test.
3. After SDK warm-up, perform at least 10 navigations to/from Budgets, 10 fictional expense saves, and enough normal API calls for a stated sample count. Record exact date/time range, build commit, test device/browser and environment. Induce one controlled local backend outage, confirm at least one failed API event, then recover.
4. In LogRocket, find `fm_route_load`, `fm_api_request`, `fm_finance_save` under custom events. Use the definitions above to create a dashboard named `FitMarket M2 — Finance performance` with three views. Save its actual dashboard URL.
5. Capture **genuine** screenshots with visible chart values, time range and counts. Save screenshots alongside the report (not API tokens or identifiers). Record these fields after verification:

   - Live dashboard URL: **PENDING**
   - Observation start/end and timezone: **PENDING**
   - Commit/build: **PENDING**
   - Navigation samples, p95 and route groups: **PENDING**
   - API request samples, failure samples, error percentage: **PENDING**
   - Successful finance-save samples and p95; failed-save count: **PENDING**
   - Replay privacy verified: **PENDING**
   - Screenshots and locations: **PENDING**

6. Turn recording off again locally and confirm `enabled: false` in committed configuration. If no access or charts are unsupported, explicitly document that instead of claiming compliance.

## 5. Final report handoff

`docs/M2_REPORT.html` is the existing 3-page draft and `output/pdf/FitMarket-M2-Report.pdf` is a locally exported draft described in the release handoff; the PDF is not necessarily versioned in GitHub. The report currently includes **local** evidence only. Replace or supplement that portion with actual LogRocket dashboard outcomes and screenshot(s), clearly labeled. Maintain three A4 pages; fill official registered team details; review and export final PDF. Do not represent local diagnostics as LogRocket charts.

## 6. Acceptance checklist

- [x] Finance API and charts integrated.
- [x] Server-owned paid order, membership payment and refund finance effects connected.
- [x] Three custom metrics implemented and locally checked.
- [x] CI Angular/Laravel/browser workflows green at `542ac8a90595`.
- [ ] Authorized LogRocket project/session ingestion verified.
- [ ] Three supported metric visualizations and actual screenshots obtained.
- [ ] Real-sample case-study results documented, privacy replay checked.
- [ ] Report updated with verified live evidence and re-exported as three-page PDF.
- [ ] Team approves final deliverables and records demo video.
