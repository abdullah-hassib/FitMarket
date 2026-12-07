# Omar's supplied LogRocket evidence — 7 December 2026

This page records the **user-supplied** files `Omar-Taha-LogRocket.pdf` and `Omar-Taha-LogRocket.zip` and their screenshots/CSV. The evidence was captured by Omar; the team report was updated using the supplied artifacts. We did **not** independently sign in to LogRocket or inspect the underlying sessions.

## Supplied observed results

| Event | Time window | Count | Dashboard aggregation | Result |
| --- | --- | ---: | --- | ---: |
| `fm_route_load` | 2026-11-30 to 2026-12-07 | 2 | p95 of elapsed ms | **267.2 ms** |
| `fm_finance_save` | 2026-11-30 to 2026-12-07 | 1 | p95 of elapsed ms | **1258.8 ms** |
| `fm_api_request` | 2026-11-30 to 2026-12-07 | 10 | mean of 0/1 failure flag × 100 | **0%** (0 failures) |

The supplied report dates dashboard activity to **1 December 2026, 6:57 PM Cairo** and states that there was **one matching LogRocket session**. A save p95 computed from one observation is merely that observation, and route p95 from two observations is not robust. No before/after improvement, production availability or typical latency can be concluded from these limited data.

- [Route p95 chart](https://app.logrocket.com/5u9pk9/fitmarket/metrics/314611)
- [Finance-save p95 chart](https://app.logrocket.com/5u9pk9/fitmarket/metrics/314612)
- [API error chart](https://app.logrocket.com/5u9pk9/fitmarket/metrics/314613)

The dashboard URLs may require authorized LogRocket sign-in. The supplied ZIP includes `dashboard.jpg`, `route-dashboard.jpg`, `save-dashboard.jpg`, `api-dashboard.jpg`, supporting count/detail screenshots and `measurements.csv`. Those images were reviewed when preparing the final report PDF, but were supplied separately rather than committed as binary assets to this source repo.

## Demo result described by Omar

An accountant created a fictional EGP 10.20 expense and reloaded the finance view. Total expenses changed **45.00 → 55.20 EGP**, and balance changed **105.00 → 94.80 EGP**. The new expense persisted after reload. The route timer ends two animation frames after Angular routing; the save timer includes the write and report refresh, so these intervals are not directly equivalent.

## Release/report status

- [x] Live LogRocket dashboard charts and measured counts are present in team-supplied evidence.
- [x] Report text updated with event definitions, numbers and interpretation.
- [x] A new three-page PDF version with Omar's actual dashboard screenshot was generated for the final Drive bundle.
- [ ] Check that a project member can access the three dashboard URLs and review event privacy masks. The supplied PDF does not establish privacy replay verification.
- [ ] Confirm Omar's **official registered full name**: his document says **Omar Taha**, while the earlier Milestone 1 team report says **Omar Abdelhady**.
- [ ] Confirm four GIU email addresses; record final two-minute demonstration; upload PDF, source and video to Drive; submit and verify course link.

**The deliverable is evidence of instrumentation and successful demo observations, not a statistically powered performance study.**
