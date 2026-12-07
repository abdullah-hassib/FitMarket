# Two-minute release demo

Recording status: recording plan only. Capture a genuine two-minute screen recording using disposable fictional data.

| Time | Show | Narration |
| --- | --- | --- |
| 0:00–0:17 | Register a fresh trainee, sign in, refresh | Laravel restores the account from a session cookie. |
| 0:17–0:36 | Save profile; choose Basic; issue invoice | Membership requests are pending until a successful simulated payment. |
| 0:36–0:57 | Decline, then approve; confirm active status; cancel; manually refund | Declines leave state unchanged. Cancellation and refund are separate. |
| 0:57–1:16 | Browse Shop, add one item, checkout, open order history | The server validates stock and records one order and one stock decrement. |
| 1:16–1:39 | Switch to accountant; compare Shop and Training ledger; open payroll report | Shop income uses paid totals; Training refunds reverse the original payment. |
| 1:39–2:00 | Show Omar’s three metrics, then logout | Explain route time, failed-request rate and finance-save latency. Show the 7 December charts. One deliberate failure in 54 requests recovered after Retry. |

Prepare a separate demo database with migrations, `FinanceDemoSeeder` and `PayrollSeeder`. Keep the fictional password off camera. Start with Basic available and a stocked shop product. Seeded staff usernames are `finance-admin` and `finance-accountant`. To recover the demo admin, run `php backend/artisan fitmarket:demo-admin` from the root in interactive PowerShell. Record in a fresh browser profile with notifications disabled. Check timing, audio, readable zoom and masked credentials before sharing. Use the [local startup commands](M2_FINAL_HANDOFF.md).
