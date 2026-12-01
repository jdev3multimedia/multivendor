# Module: Abandoned Cart Management

- Status: **frozen**
- Frozen date: 2026-11-05
- Depends on: Cart, CRM consent, Notifications, Coupons (optional)
- Not a checkout reservation (no stock hold)

---

## Frozen decision summary

| Topic | Decision |
|-------|----------|
| Definition | Cart with ≥1 item, **no confirm** for **2 hours** (Tenant-configurable 1–72). Active browsing is not abandoned |
| Who | Logged-in customers always; guests only if email or phone was captured |
| Opt-out | Marketing consent off or channel opt-out → **no reminder** |
| Reminders | Max **2** (at +2h and +24h). Stop if cart emptied, checkout confirmed, or opt-out |
| Recovery coupon | Optional Tenant template; funding rules of Coupon freeze apply; not auto-created unless Tenant enables |
| Recovery | Parent order that contains the same cart id within **7 days** counts as recovered |
| Guest merge | If guest later logs in, attach cart to user when session links |
| Stock | Reminders do not reserve inventory |

---

## 1. Overview
Conversion recovery via the Notification engine. Cart service remains source of cart lines.

---

## 2. Subfeatures
Detect abandonment; store snapshot (items, value, currency, tenant, customer); reminder jobs; suppression; recovered-order attribution; simple report (sent, recovered count, recovered net sales).

---

## 3. Actors
Tenant Admin: timeout, reminder copy (templates), enable recovery coupon.  
Customer: opt out via consent.  
Vendor: no abandoned-cart PII.

---

## 4–8.
Jobs on `notifications` queue.  
DB: `abandoned_carts`, `abandoned_cart_reminders`.  
Events: `cart.abandoned`, `cart.recovered`.  
Rules: one active abandoned record per cart; idempotent reminders.

---

## 9–14.
Tests: no send before timeout; no send after opt-out; no send after confirm; recovery attribution; tenant isolation.  
Deferred: SMS-only win-back sequences beyond 2 touches, on-site exit intent.
