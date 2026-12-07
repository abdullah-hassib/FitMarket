# FitMarket performance case study · 7 December 2026

On 7 December, an accountant saved ten fictional expenses of EGP 1.25 each. LogRocket recorded 22 navigations (p95 80.5 ms) and ten successful saves (p95 1,395.3 ms). A simulated HTTP 503 caused one failure in 54 requests (1.85%). Retry restored all ten records and EGP 12.50 in expenses.

[Live dashboard](https://app.logrocket.com/5u9pk9/fitmarket/metrics/314540) · [Dashboard capture](logrocket/dec7-overview.jpg) · [Local diagnostics](logrocket/dec7-local.tsv)

## Reproduce the run

Use the production Angular build from main `0a80b64`, Laravel 12 and an isolated demo database. The measured run used PHP 8.4, SQLite and a Chromium browser on Windows, from 05:03 to 05:05 Cairo time (UTC+2). Enable the configured SDK only for this fictional demo. Wait for initialization, sign in as a demo accountant, then open Budgets. Add one Training expense of EGP 1.25. Return through Home and repeat until ten rows appear. For the next visit, have a local test proxy return HTTP 503 on finance reads. Check the [error](logrocket/outage.jpg), restore the API and press Retry. Verify [the recovered balance](logrocket/recovery.jpg) is EGP -12.50 with no duplicate expenses. Turn recording off afterwards.

## Observations

Select 7 December in LogRocket. Read the rightmost daily column in the screenshots, not the entire week. Each count comes from Total Events for that event name. The earlier 1 December sample is separate.

| Metric | Daily result | Event count |
| --- | --- | --- |
| [Route p95](logrocket/dec7-routes.jpg) | 80.5 ms across login, home and budgets | [22](logrocket/dec7-routes-count.jpg) |
| [Save p95](logrocket/dec7-saves.jpg) | 1,395.3 ms, zero failed saves | [10](logrocket/dec7-saves-count.jpg) |
| [API mean failure flag](logrocket/dec7-api.jpg) | 0.02 rounded. One failure divided by 54 gives 1.85% | [54](logrocket/dec7-api-count.jpg) |

Local diagnostics recorded one login, ten home and eleven budget routes, including the outage visit. They recorded 55 requests with one failure (1.82%). Local counting starts before the asynchronous SDK is ready, which can explain the extra local request. The outage affected reads after the tenth save. No failed save was retried. The [replay](logrocket/dec7-replay.jpg) showed masked text and form areas, an empty network panel and custom event names. Local recordings may omit images or styles, so this check does not prove every asset was masked. Network and console collection are disabled in the SDK configuration.

The save timer includes the write and report refresh. Navigation ends after rendering begins. Timing the write and refresh separately would help locate the delay. This small local run cannot establish production performance.
