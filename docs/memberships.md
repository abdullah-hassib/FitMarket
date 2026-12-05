# FitMarket memberships

Run `php artisan migrate` from `backend/` to add the membership plans and
subscriptions tables. The plans migration seeds three rows keyed by their
unique slugs. A subsequent migrate leaves those rows in place.

| Plan | Price | Duration | Benefits |
| --- | ---: | ---: | --- |
| Basic | 500 EGP | 1 month | Gym access, basic equipment |
| Standard | 1,200 EGP | 3 months | Gym access, group classes, fitness assessment |
| Premium | 4,000 EGP | 12 months | Full gym access, group classes, personal training sessions, fitness assessment |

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

## Part 5 integration

Use the subscription UUID as the invoice reference and use the stored user,
price in integer cents, and plan duration as the source of truth. After
verifying an invoice and a successful payment, invoke
`Memberships::activateAfterPayment($ownerId, $subscriptionId)` within the
same database transaction. Acquire locks in owner-first order when writing
membership, invoice, and payment state. The activation operation accepts
pending subscriptions only and has no public route.

Invoice creation, payments, and [PR #16](https://github.com/abdullah-hassib/FitMarket/pull/16)'s invoice voiding and
refund behavior belong to Part 5. The fees page indicates that those
operations are unavailable. Existing browser payment snapshots remain
read-only for the demo budget and are excluded from the membership API.

## Verification

`composer test` runs the backend suite on in-memory SQLite by default.
The MySQL concurrency test is opt-in. Use a new disposable schema named
`fitmarket_memberships_test_…`, point the process database variables to it,
run `php artisan migrate`, and set `RUN_MYSQL_MEMBERSHIP_CONCURRENCY=1`.
Run `composer test -- --filter MembershipConcurrencyTest` to exercise two
independent connections and re-read the winning subscription through the API.
