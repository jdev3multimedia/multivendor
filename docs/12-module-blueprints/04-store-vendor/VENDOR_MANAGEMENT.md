# Module: Vendor Management

- Status: **frozen**
- Frozen date: 2026-11-04
- Depends on: Users/RBAC, Tenancy, Document storage, Subscriptions, Finance (bank/payouts), Stores
- Enables: Stores, Products, Vendor app, Payouts

---

## Frozen decision summary

| Topic | Decision |
|-------|----------|
| Scope | One vendor belongs to **one tenant** at launch (multi-tenant vendors deferred) |
| Approval | Independent of product approval: Auto / Manual / First-time (Tenant-configurable) |
| KYC | Required docs configurable by Tenant; block payouts until KYC complete if policy on (default **on**) |
| Bank details | Stored encrypted; visible only to finance permissions |
| Staff | Vendor invites staff with granular roles |
| Performance | Tracked; Tenant may warn/suspend on thresholds |
| Commission | Vendor-level overrides allowed in Finance matrix |

---

## 1. Overview
Seller account lifecycle separate from stores: onboarding, KYC, bank/tax profiles, staff, performance, finance views.

---

## 2. Subfeatures

### 2.1 Onboarding
Registration (self or admin-created); business + owner info; KYC uploads; bank account; tax IDs (e.g. GSTIN); licence; agreement acceptance; submit → review → approve/reject.

### 2.2 Dashboard
Sales, orders, products, inventory alerts, earnings, commission, payouts, reviews, promotions, subscription package, performance scorecards.

### 2.3 Operational defaults
Default prep time, fulfilment modes allowed, return policy text, min order defaults (overridable per store).

### 2.4 Staff
Invite by email/phone; roles (store manager, order manager, inventory, accountant, marketing); revoke; branch scoping.

### 2.5 Finance view
Gross sales, commission, funding discounts, refunds, gateway fee note (platform-borne at launch), available/pending/on-hold, payout requests/history — read models from Payment freeze.

### 2.6 Performance
Acceptance/reject/cancel rates, fulfilment time, ratings, refund rate, complaints. Configurable warning → suspension rules.

---

## 3. Actors
Super Admin (audited cross-tenant); Tenant Admin (approve/suspend/KYC); Vendor owner; Vendor staff; Customer sees public storefront only.

---

## 4. Automations
Onboarding reminders; KYC expiry; performance threshold alerts; payout blocked if KYC incomplete.

---

## 5. Database
`vendors`, `vendor_profiles`, `vendor_documents`, `vendor_bank_accounts` (encrypted), `vendor_tax_profiles`, `vendor_approvals`, `vendor_staff`, `vendor_performance_snapshots`.

---

## 6. APIs
Vendor onboarding/auth; Admin review; Vendor app dashboard summaries; webhooks `vendor.approved|suspended`.

---

## 7. UI
Applications queue, vendor detail, KYC viewer, staff, performance, finance summary (Shopify-pattern).

---

## 8. Rules
- Cannot create products/stores for selling until vendor approved (when manual/first-time requires it).  
- Product approval still independent.  
- Bank change requires re-verification + audit.  
- Suspend vendor → pause stores + reject new orders policy (configurable; default pause new orders).

---

## 9–14.
Object storage for docs; optional KYC provider later.  
Permissions: `vendors.view|approve|suspend|kyc.review|staff.manage|finance.view`.  
Tests: approval modes; IDOR; payout block without KYC; suspend cascades.  
Deferred: vendor operating in multiple tenants; marketplace-wide vendor migration.
