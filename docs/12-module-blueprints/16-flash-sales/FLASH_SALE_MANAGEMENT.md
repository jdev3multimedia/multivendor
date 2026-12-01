# Module: Flash Sale Management

- Status: **frozen**
- Frozen date: 2026-11-04
- Depends on: Product, Inventory reservations, Cart/Orders, Coupons (stacking), Finance funding

---

## Frozen decision summary

| Topic | Decision |
|-------|----------|
| Owner | Tenant Admin creates/publishes; vendors may **nominate** products for approval (optional) |
| Stock | **Campaign stock** cap per product + real branch stock; checkout uses min(campaign remaining, branch available) |
| Oversell | Atomic decrement of campaign stock + normal reservation on confirm |
| Price | Flash price replaces regular for eligible window; coupons apply after flash price |
| Funding | Flash discount treated as **vendor-funded** by default unless Admin sets platform/shared funding on campaign |
| Schedule | Start/end mandatory; countdown on storefront |
| Per-customer cap | Supported (default 1 purchase per customer per flash SKU if set) |

---

## 2. Subfeatures
Campaign CRUD; product lines (flash price, qty, caps); status; storefront upcoming/active; analytics; inventory protection jobs.

---

## 3–14.
DB: `flash_campaigns`, `flash_campaign_products`.  
Tests: concurrent sell-out; expiry; funding default; coupon after flash.  
Deferred: multi-vendor competitive flash auctions.
