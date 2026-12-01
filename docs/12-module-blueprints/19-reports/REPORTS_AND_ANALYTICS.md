# Module: Reports & Analytics Management

- Status: **frozen** (scope freeze — build phased)
- Frozen date: 2026-11-04
- Depends on: Read models from Orders, Payments, Catalog, Delivery, Customers, Marketing, Subscriptions
- Rule: Reports are **not** source of truth; never write back to ledgers

---

## Frozen decision summary

| Topic | Decision |
|-------|----------|
| Levels | Super Admin (platform), Tenant Admin (marketplace), Vendor (own data only) |
| Money metrics | Always distinguish **gross vs net**; never sum mixed currencies without FX policy |
| Launch dashboards | Sales, Orders, Vendors/Stores, Products, Customers, Delivery, Finance (commission/payouts), Subscriptions (SaaS) |
| Custom builder | **Phase later**; launch = fixed reports + filters + CSV export |
| Heavy exports | Async jobs + secure download; permission-gated |
| Freshness | Near-real-time for ops counters; finance reports T+0 from ledger projections with stated lag SLA |

---

## 1. Overview
Decision support at three scopes with privacy and isolation.

---

## 2. Subfeatures (launch set)
### Sales — gross/net, orders, AOV, by day/week/month, category/product/vendor/store/branch/zone  
### Orders — status mix, cancel/return/refund rates, fulfilment/delivery times, payment method, channel  
### Vendor/Store — revenue, commission, outstanding, payouts, ratings, cancel rate  
### Finance — platform commission, MDR expense, payables, payouts, refunds, taxes, discount subsidy, wallet liabilities, SaaS revenue  
### Customers — new/returning/active, CLV (basic), frequency  
### Inventory — on-hand, low/OOS, movements (vendor-scoped)  
### Marketing — coupon cost, flash performance, ad spend (when module on)  
### Delivery — completed/failed, rider performance, COD outstanding  

### Export
CSV sync for small; async for large; audit downloads.

### Builder (deferred)
Saved reports, schedules, PDF — after launch dashboards stable.

---

## 3–14.
Actors scoped strictly. DB: projection tables / materialized summaries optional.  
UI: Shopify-like report pages + date filters.  
Tests: vendor cannot see other vendor; currency isolation; gross≠net checks.  
Deferred: full BI warehouse; ML forecasting.
