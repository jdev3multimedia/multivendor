# Module: POS Management

- Status: **frozen**
- Frozen date: 2026-11-05
- Depends on: Catalog, Inventory, Tax, Payments, Orders, Users
- Module-gated. Off until the tenant enables POS and the plan allows it

---

## Frozen decision summary

| Topic | Decision |
|-------|----------|
| Stock and money | Same branch inventory and the same ledger as online. `sales_channel=pos` |
| Order shape | One parent order and one suborder for that vendor/branch (no multi-vendor cart on POS) |
| Tenders | Cash recorded on the shift; card/UPI through the same payment adapters; customer wallet if the tenant wallet is on |
| Discounts | Cashier may apply only **pre-approved POS discount reasons** created by Tenant Admin, with funding set on that reason |
| Offline | **Not at launch.** The terminal must reach the API. No local queue that can oversell |
| Shift | Open with float, close with counted cash. Variance is an audit event, not a silent ledger edit |
| Barcode | Lookup by barcode, then SKU. Barcode is not the SKU uniqueness key |
| Receipt | PDF/print payload from the server. Tax snapshot matches the order |
| Returns | POS returns use the Returns module against that POS suborder |

---

## 1. Overview
In-store selling for a branch without a second inventory or a second commission engine.

---

## 2. Subfeatures
Terminal registration; cashier login; product search/scan; cart; tax; pay; receipt; shift open/close; daily tender report.

---

## 3. Actors
Vendor cashier: sell on assigned branches.  
Vendor owner / Tenant Admin: terminals, discount reasons, shift review.  
Customer: optional receipt phone/email.  
Super Admin: module entitlement only.

---

## 4–8.
DB: `pos_terminals`, `pos_shifts`, `pos_tenders`, `pos_discount_reasons`. Orders carry `sales_channel` and `pos_terminal_id`.  
API under `/api/v1/vendor/pos/*`, idempotent checkout confirm.  
Stock reservation still happens at confirm, with a short POS TTL (default **2 minutes**) then immediate capture.

---

## 9–14.
Permissions: `pos.sell`, `pos.shift.manage`, `pos.discounts.manage`.  
Tests: cannot sell another branch; cash tender ties to shift; offline request rejected; discount without a reason rejected; inventory matches a web sale.  
Deferred: offline queue, hardware printer SDK, multi-vendor POS.
