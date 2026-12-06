# Milestone 2 browser acceptance checklist

Use a disposable seeded environment and fictional credentials. Check desktop at 1440 px, tablet at 768 px and mobile at 390 px. Verify keyboard focus, labels, loading and empty states, and readable feedback on rejected requests.

- [ ] Register a trainee, sign in, refresh, and confirm logout invalidates the session.
- [ ] Edit a profile and reload it. Check cross-account restrictions, guest access and an expired session.
- [ ] Request a Basic membership and create its invoice. Decline a test payment, approve one, and verify the Training entry and activation. Cancel within seven days and request the manual simulated refund. Confirm one reversal and a rejected second refund.
- [ ] Search, filter and sort the shop. Add a product to cart, simulate a decline and then an approval, check stock, and reload order history. Verify the Shop total equals the receipt and stock changes once after replay.
- [ ] As an accountant, filter finance reports, save an expense, reload, and export a November 2026 payroll report.
- [ ] As an admin, open product management and verify the account management page explains its deferred operations. As a trainee, confirm finance and payroll API requests return 403.
- [ ] Remove the CSRF header from a state-changing request and expect 419. Stop the disposable backend, verify the UI reports a failure, and retry after restoring the API.
- [ ] View the local performance diagnostics. Verify populated live LogRocket charts separately using the authorized fictional environment.

The automated run and its media are described in the [final handoff](M2_FINAL_HANDOFF.md).
