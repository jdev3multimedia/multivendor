# Module: Referral & Loyalty Management

- Status: **frozen**
- Frozen date: 2026-11-05
- Depends on: CRM (tenant customer), Orders, Notifications, Finance
- Ledgers are **not** cash wallets and **not** each other

---

## Frozen decision summary

| Topic | Decision |
|-------|----------|
| Launch | **Both** basic referral and basic loyalty. Tiers, birthday bonuses, vendor-referral programs **later** |
| Scope | Programs are **per tenant** |
| Referral reward | Referrer rewarded when referred customer’s **first parent order** is **completed** (all active suborders delivered) and not fully refunded |
| Self-referral | Forbidden (same user, same phone, same device signal = block + review flag) |
| Refunds | Full refund of the qualifying order **reverses** unpaid referral reward; if already issued as points, claw back points (floor at 0) |
| Reward type launch | Loyalty **points** only (not cash). Optional coupon reward **later** |
| Loyalty earn | Tenant rate, default **1 point per 100 minor-currency units** of **commissionable merchandise after refunds** (server-side). Delivery fees excluded |
| Redeem | Points → checkout discount treated as **platform-funded or tenant-funded** (Tenant setting; default **tenant/platform subsidy**, not vendor-funded) so vendor commissionable base is not reduced unless Tenant selects vendor-funded |
| Expiry | Points expire **12 months** after earn (configurable) |
| Stacking | Points discount follows coupon stacking policy (default: points may apply with one coupon only if Tenant enables; default **off**) |

---

## 1. Overview
Growth programs with separate point and referral ledgers. Checkout asks Laravel for redemption value; clients cannot set the discount.

---

## 2. Subfeatures
### Referral
Code/link per customer per tenant; invite share; qualification event; fraud flags; history.

### Loyalty
Earn on completed parent order; redeem quote at checkout; expiry job; history; adjust on refund/cancel.

---

## 3. Actors
Tenant Admin: enable programs, rates, expiry, funding of redemption.  
Customer: view balance, share code, redeem.  
Vendor: no loyalty liability admin.  
Super Admin: no cross-tenant point pooling.

---

## 4–8.
DB: `referral_codes`, `referral_attributions`, `loyalty_accounts`, `loyalty_entries` (append-only).  
Redeem creates a discount allocation with funding snapshot (Order/Coupon rules).  
Jobs: qualify referral, expire points, claw back on refund.

---

## 9–14.
Permissions: `loyalty.manage`, `referrals.manage`.  
Tests: self-referral blocked; reward only after complete; refund clawback; redemption cannot exceed balance; tenant isolation.  
Deferred: tiers, paid memberships, vendor referral bounties, cash wallet conversion.
