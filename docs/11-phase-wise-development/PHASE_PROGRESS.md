# Phase progress

| Phase | State |
|-------|--------|
| 01–02 | Laravel app, MySQL `multivendor_saas`, tenant host resolution |
| 03–04 | Login, roles, audit log, platform marketplace switch |
| 05 | Modules and zones. Pharmacy cannot be enabled |
| 06 | Store approval, branches, staff |
| 07 | Categories, products, SKU per store, approval |
| 08 | Branch stock, receipts, reservations, sale movements |
| 09 | Public shop at `/shop/{slug}` and `GET /api/v1/catalog` |
| 10 | Parent order, one vendor suborder, cancel unpaid order, idempotency key. Paid suborders advance one fulfilment step at a time through completed |
| 11 | Cash-on-delivery capture, append-only ledger, 10% commission, vendor or platform coupon funding |
| 12 | SaaS plans and a tenant subscription row |
| 13 | Riders and delivery offer/accept API |
| 14 | Percent coupons |
| 15 | Support tickets from the shop, close in admin |
| 16 | Business modules stay the vertical switch. Bundle component stock is still one SKU |
| 17 | Vendor suborder API and rider assignment API by bearer token |
| 18 | Tenant host is stored on marketplace create. Per-store domains are later |
| 19 | Feature tests cover isolation, oversell, idempotency, commission, and rider scope |
| 20 | System health page checks the database. Backup drills stay an operations task |

Still deferred, with a reason: live Razorpay and Stripe charges, e-invoice filing, map polygons, MFA, mobile app binaries, Meilisearch, and load tests. Those need provider accounts or a drill, not more panel placeholders.
