# FitMarket memberships

Run `php artisan migrate` from `backend/` to add the membership plans and
subscriptions tables. The plans migration seeds three rows keyed by their
unique slugs. A subsequent migrate leaves those rows in place.

| Plan | Price | Duration | Benefits |
| --- | ---: | ---: | --- |
| Standard | 500 EGP | 1 month | Gym access, basic equipment |
| Premium | 1,200 EGP | 3 months | Gym access, group classes, fitness assessment |
| Deluxe | 4,000 EGP | 12 months | Full gym access, group classes, personal training sessions, fitness assessment |

## API

| Request | Result |
| --- | --- |
| `GET /api/membership-plans` | Public catalog ordered by duration |
| `GET /api/memberships` | Signed-in account's history |
| `GET /api/memberships/{id}` | One owned subscription |
| `POST /api/memberships` | Accepts `{"planId":"basic"}` and returns a pending subscription with `201` for a trainee |
| `POST /api/memberships/{id}/cancel` | Cancels an eligible owned subscription |

Responses wrap the resource or list in `data`. Mutations use the existing
Sanctum session and CSRF cookie flow. Invalid plans return `422`, guests receive
`401` for private routes, and non-trainees receive `403` on requests to create a
subscription. Foreign subscription IDs return `404`. A duplicate open
subscription or invalid state transition returns `409`.

## Lifecycle

- A trainee may have one pending or unexpired active subscription. Creation,
  cancellation, and activation take an InnoDB lock on the owner row first, so
  requests serialize even before the trainee has a subscription.
- Owners may withdraw pending subscriptions at any time. Active subscriptions
  can be cancelled from the start time through exactly 168 hours after it,
  inclusive. Cancellation records `cancelledAt` and stops access. Repeat
  cancellation and cancellation of expired subscriptions are rejected.
- The trusted activation operation sets the start time and adds the selected
  number of calendar months, clamping to the target month's last day.
  An active subscription is reported as expired as soon as its end time is
  reached. Queries and transition checks use that boundary without relying on
  a scheduled job to rewrite rows.
- The Angular page reads the catalog and its account-scoped history from
  Laravel. It does not import localStorage memberships.

## Invoices, simulated payments, and refunds

Run `php artisan migrate` to add `membership_invoices`, `membership_payments`,
and `membership_refunds`. Unique foreign keys allow one invoice per
subscription, one successful payment per invoice, and one full refund per
payment. Amounts are stored in cents. Each invoice copies the server-owned
subscription price and belongs to its trainee. All billing routes require a
Sanctum session, and billing records are visible only to their owner.

| Request | Result |
| --- | --- |
| `GET /api/invoices` | Owned invoice history |
| `GET /api/invoices/{id}` | One owned invoice and its refund eligibility |
| `POST /api/invoices` | Accepts `subscriptionId`. Issues an unpaid invoice for a pending subscription, or returns the existing invoice on retry. |
| `POST /api/invoices/{id}/pay` | Accepts `method` only. `test-visa` and `test-mastercard` approve; `test-decline` returns `422` without a payment or state change. A retry on a paid invoice returns the original payment. |
| `GET /api/payments` | Successful payment history, including payments later refunded |
| `POST /api/invoices/{id}/refund` | Requests an eligible full fictional refund with an empty body. Ineligible and repeated requests return `409`. |
| `GET /api/refunds` | Full refund history |

Payment marks the invoice paid and activates the pending subscription through
the internal membership service. Cancelling a pending subscription voids its
unpaid invoice. Cancelling an eligible active membership ends access and
leaves its paid invoice intact until the owner explicitly requests a refund.
Billing accepts fictional method codes only.

**Team agreement pending.** [PR #16](https://github.com/abdullah-hassib/FitMarket/pull/16)
describes cancellation without a refund, while its later demo code includes a
separate refund operation. This milestone extension permits one full fictional
refund when the paid membership was cancelled within 168 hours of activation.
Eligibility uses the cancellation time and permits a later manual request.

Billing locks the owner first and submits finance events synchronously within
the payment or refund transaction. The finance income source ID is the paid
invoice UUID. The expense uses the refund UUID and references the original
invoice UUID as `originalId`. Both go to Training. If finance rejects an
event, the transaction rolls back all billing and activation changes. The
integrated finance dashboard reads the Laravel ledger. The course brief leaves the optional refund policy to the team.

## Verification

`composer test` runs the backend suite on in-memory SQLite by default.
The MySQL concurrency test is opt-in. Use a new disposable schema named
`fitmarket_memberships_test_…`, point the process database variables to it,
run `php artisan migrate`, and set `RUN_MYSQL_MEMBERSHIP_CONCURRENCY=1`.
Run `composer test -- --filter MembershipConcurrencyTest` to exercise two
independent connections and re-read the winning subscription through the API.

Plan API IDs remain `basic`, `standard`, and `premium` for compatibility with existing subscriptions and invoices. The user-facing names are `Standard`, `Premium`, and `Deluxe`, respectively. The renaming migration updates existing databases without deleting or replacing memberships.

## Optional bonus — subscription confirmation email

After a newly approved simulated invoice payment commits its membership activation and Training income, Laravel sends one membership confirmation containing the current plan display name, duration, fictional amount, and a reminder that no real money was charged. Declined payments send no mail, and idempotent repeated payments do not send duplicate confirmations. The email operation runs after the billing transaction; a mail delivery error is logged without reversing the committed membership or payment.

For local demos, the default `MAIL_MAILER=log` writes the confirmation to `backend/storage/logs/laravel.log` instead of emailing a real inbox. Use a fictional trainee email; don't accidentally send real user data. Optional real SMTP delivery needs an explicitly configured authorized mail server (`MAIL_MAILER=smtp`, host, port, credentials and sender). Never commit mail credentials. Unit tests use Laravel `Mail::fake()` to verify correct content and no duplicate messages.
