# Module: Subscription Management

- Status: **frozen**
- Frozen date: 2026-11-04
- Depends on: Tenancy, Payments adapters, Tax, Notifications, Module entitlements
- Enables: Feature gating, limits, SaaS revenue, vendor packages ↔ commission overrides

---

## Frozen decision summary

| Topic | Decision |
|-------|----------|
| Layers | (1) **SaaS tenant → platform** plans (2) **Vendor/store packages** inside tenant (3) Customer product subscriptions **later** |
| Dual monetization | Vendor may be commission-only, subscription-only, or both (existing monetization freeze) |
| Enforcement | Laravel entitlements — never UI-only |
| Billing | Use same payment adapters; separate ledger stream from marketplace orders |
| Trials | Supported; reminders via Notification module |
| Downgrade | Existing data readable; creating beyond limits blocked |
| Commission link | Package may set commission override; snapshotted on order |

---

## 1. Overview
Two billing audiences, one module family: platform SaaS plans for tenants; vendor packages for sellers.

---

## 2. Subfeatures

### 2.1 SaaS plans
Name, description, monthly/yearly prices, currency, trial days, setup fee, limits (vendors, stores, branches, products, staff, storage, API, orders/month), feature flags (custom domain, advanced reports, white-label, API access, multi-branch, etc.).

### 2.2 Feature matrix
Examples: vendor management, advanced reports, custom domain, API, branches, white-label — plan-gated.

### 2.3 Lifecycle
Trial → active → renewal pending → past_due → grace → suspended → cancelled → expired; upgrade/downgrade/reactivate with proration policy (document: charge immediately on upgrade; credit on downgrade next cycle).

### 2.4 Vendor packages
Subscription Package, Subscriber List, Settings (reference IA). Limits + commission override fields. Tenant Admin configures packages for their marketplace.

### 2.5 Billing artifacts
Invoices, tax lines, payment history, dunning retries (3 attempts default), coupons on subscription (optional), add-ons.

### 2.6 Reminders
Trial ending, renewal, fail, grace, limit approach, feature restricted.

### 2.7 Analytics
MRR/ARR, active/trial, churn, failed payments, ARPU, plan mix, vendor package uptake.

---

## 3. Actors
Super Admin: SaaS plans & tenant subscriptions.  
Tenant Admin: own SaaS sub; vendor packages.  
Vendor: subscribe to packages.  
Customer: N/A at launch for product subs.

---

## 4–8. Automations / DB / APIs / UI / Rules
Renewal charges, dunning, entitlement refresh, reminder workflows, usage meters.  
Tables: `plans`, `plan_features`, `subscriptions` (audience enum), `subscription_items`, `invoices`, `invoice_lines`, `subscription_events`, `usage_records`.  
APIs: billing portal, webhook reuse, admin CRUD.  
UI: plans, subscribers, invoices, entitlement matrix.  
Hard limits block creates; soft limits warn (configurable per limit type — default hard for stores/products/vendors).

---

## 9–14.
Integrations: payment adapters, tax, notifications.  
Permissions: `saas.plans.manage`, `saas.subscriptions.manage`, `vendor_packages.manage`.  
Tests: entitlement deny; grace; proration; isolation of vendor packages per tenant.  
Deferred: customer product subscriptions; usage-based overage billing complexity.
