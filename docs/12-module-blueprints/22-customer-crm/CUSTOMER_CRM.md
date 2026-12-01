# Module: Customer Management & CRM

- Status: **frozen**
- Frozen date: 2026-11-05
- Depends on: Users (global auth), Orders, Notifications, Support, Wallet/Loyalty (read), Consent
- Identity: **global login**, **tenant-scoped** customer profile, orders, loyalty, and segments

---

## Frozen decision summary

| Topic | Decision |
|-------|----------|
| Profile scope | One auth user may shop many tenants; CRM data (orders, notes, segments, loyalty, consent) is **per tenant** |
| Addresses | Saved per tenant by default; copy across tenants only with explicit consent (later). Launch: addresses are tenant-scoped |
| Vendor visibility | Name, phone, delivery address **for their suborders only**. No full CRM, no other vendors’ history, no lifetime value |
| Segments launch | `new`, `returning`, `inactive` (no order in 60 days), `high_value` (Tenant threshold). VIP = manual flag |
| Segments later | At-risk scores, ML, predictive churn |
| Engagement | Consent required for marketing. Transactional messages follow Notification freeze |
| Notes | Tenant staff only; never shown to vendor or customer |
| Export | Customer can request data export (privacy); Tenant Admin export is permission-gated and audited |

---

## 1. Overview
Tenant marketplace CRM on top of global authentication: profile, addresses, order history, groups, consent, and basic retention metrics.

---

## 2. Subfeatures
### 2.1 Profile
Name, email, phone, avatar, language, timezone, marketing consent, account status, wishlist (tenant-scoped).

### 2.2 Addresses
Label, lines, city, postal code, lat/long optional, default flag. Used by checkout zone checks.

### 2.3 Segments
Rules evaluated by jobs: new = first completed order age &lt; 30 days or zero orders but registered; returning = ≥2 completed parent orders; inactive = no completed order in 60 days (configurable); high_value = net spend ≥ Tenant threshold.

### 2.4 Engagement hooks
Segments feed Notifications/coupons later. Birthday campaigns **later**. Abandoned cart and review requests are separate frozen modules/events.

### 2.5 Retention metrics
Repeat rate, order count, net sales, AOV, last order date. CLV = net merchandise after refunds (simple). No mixed-currency sums.

---

## 3. Actors
Tenant Admin: CRM list, segments, notes, consent view.  
Customer: own profile, addresses, consent.  
Vendor: suborder contact fields only.  
Super Admin: audited cross-tenant only.

---

## 4–8.
DB: `customer_profiles` (user_id + tenant_id unique), `customer_addresses`, `customer_segments`, `customer_notes`, `marketing_consents`.  
APIs: customer profile/addresses; admin CRM list/filter.  
UI: customer table (Shopify pattern), profile drawer, segment filter.  
Rules: PII minimized in logs; vendor API must not return segment or notes.

---

## 9–14.
Permissions: `customers.view|notes|export|segment.view`.  
Tests: tenant isolation; vendor cannot read other customers; consent off blocks promo sends.  
Deferred: cross-tenant address sync, predictive segments, CDP.
