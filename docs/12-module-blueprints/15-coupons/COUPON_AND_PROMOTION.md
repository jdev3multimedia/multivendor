# Module: Coupon & Promotion Management

- Status: **frozen**
- Frozen date: 2026-11-04
- Depends on: Cart/Orders (allocation rules), Product funding rules, Customers, Finance
- Align: Order freeze coupon allocation + Product §2.11 funding

---

## Frozen decision summary

| Topic | Decision |
|-------|----------|
| Who creates | **Tenant Admin** (Platform Admin for platform-wide). Vendor-proposed coupons **later** |
| Funding | Required on every coupon: platform / vendor / shared (with split %) |
| Stacking | Default **no stack** with other coupons; flash price interacts as merchandise base before coupon (document: coupon applies after sale/flash price) |
| Allocation | Eligible lines only; proportional to merchandise share (Order freeze) |
| Abuse | Per-customer limits, total budget cap, rate limit validate endpoint |
| Types launch | Percentage, fixed amount, free delivery, first-order |
| Types later | BXGY, referral-linked, subscription coupon |

---

## 2. Subfeatures
Create fields (code, title, type, value, dates, min order, max discount, usage caps, vendor/store/category/product scope, funding); validate API; redemptions ledger; analytics; disable.

---

## 3–14.
DB: `coupons`, `coupon_redemptions`, funding columns.  
Tests: ineligible vendor gets 0; funding→commission; budget exhausted; stack denied.  
Deferred: vendor self-serve coupons; automatic unique code batches.
