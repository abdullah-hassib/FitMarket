# Milestone 2 storage and security

- **MySQL** is authoritative for accounts, profiles, subscriptions, invoices, successful payments, refunds, department ledger entries, payroll runs, products, stock, and completed orders. Historic order lines snapshot the purchased product name, quantity, and price.
- **Laravel sessions** keep identity on the server. The encrypted HttpOnly session cookie restores the account via `GET /api/session`; login rotates its ID and logout invalidates the session. Sanctum validates XSRF tokens on cookie-authenticated writes. Use HTTPS and secure cookies outside local HTTP development.
- **Display and sound preferences** are presentation settings. Laravel initializes the readable `fitmarket_compact_view` cookie to the default if missing or invalid. Angular can change it. The value cannot affect authentication or permissions.
- **Browser storage** keeps the draft cart, harmless UI preferences and a retry key for an unfinished checkout. Laravel independently validates the buyer, items, price, discount and stock. Existing browser demo records are not imported into authoritative tables.
- **Demo payments** use fictional methods. No real money moves, and the API does not accept or persist PAN, CVV or expiry. Finance entries are posted inside successful domain transactions with stable source IDs.
- **Telemetry** remains opt-in. Inputs and private sections are masked, request bodies/network and console capture are disabled, and event groups omit identifiers. Verify these protections in an authorized demo replay before including external screenshots.
