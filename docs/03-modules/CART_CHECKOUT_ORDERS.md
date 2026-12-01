# Cart, checkout and order management

Specify guest/authenticated cart behavior, cart persistence, multi-vendor split, shipping/pickup, **multi-tax** calculation, **multi-currency** pricing/checkout, fees, coupons, payment authorization/capture, order state machine, partial fulfillment, cancellations, returns, refunds, invoices and notifications. Locale-aware receipts/notifications via multi-language templates (`TAX_CURRENCY_I18N.md`).

## Frozen architecture + Order Management
See `ARCHITECTURE_DECISIONS_FROZEN.md` and frozen `docs/12-module-blueprints/03-order-management/ORDER_MANAGEMENT.md` (fees per suborder, coupon allocation, reject-one-continues, COD per suborder, nearest branch, state machines).

## Platform order list filters (reference IA)
All, Scheduled, Pending, Accepted, Processing, Order On The Way, Delivered, Canceled, Payment Failed, Refunded, Offline Payments. Also: Order Refunds → Refund Requests; Flash Sales (promotion-linked order inventory).

## Required state machines
Document separate state machines for **parent order**, **vendor suborder**, payment, fulfillment/delivery, refund and settlement. Do not overload one status field. Map UI filter labels to those state machines explicitly; do not treat filter labels as a single stored status enum.

## Reliability
- Use idempotency for checkout and payment callbacks.
- Use DB transactions for order creation and stock reservation.
- Use row-level locking or atomic conditional updates for inventory.
- Use an outbox/retry strategy for external side effects.
- Never trust price, discount, tax, shipping fee or commission totals supplied by the browser; calculate server-side.
