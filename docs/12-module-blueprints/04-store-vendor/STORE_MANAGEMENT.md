# Module: Store Management

- Status: **frozen**
- Frozen date: 2026-11-04
- Depends on: Vendor (onboarding), Zones, Modules/verticals, Subscriptions/entitlements, Users/staff, Product (branch price/stock), Orders, Delivery settings
- Enables: Storefront discovery, checkout branch resolution, POS terminals, vendor ops

**Vendor ≠ Store ≠ Branch** (frozen distinction).

---

## Frozen decision summary

| Topic | Decision |
|-------|----------|
| Ownership | Store belongs to one vendor within one tenant |
| Branches | Multi-branch at launch; shared catalogue SKU; per-branch price/stock/hours (Product freeze) |
| Approval | Independent of product approval; modes Auto / Manual / First-time (Tenant-configurable), aligned with vendor policy toolkit |
| Categories | Store selects Admin-defined store categories / vertical modules only |
| Open/close | Explicit ops toggles + schedule; closed stores hidden from customer discovery |
| Serviceability | Zone assignment required for delivery; pickup may use branch geo only |
| Entitlements | Max stores/branches enforced from SaaS + vendor package limits |
| Custom domain | Store-level custom domain **later**; tenant white-label first |

---

## 1. Overview
Manage every sellable storefront and its branches: registration, approval, branding, hours, capacity, delivery/pickup flags, zone coverage, analytics.

---

## 2. Subfeatures

### 2.1 Store profile
Name, slug, logo, cover, description (i18n), store category, vendor_id, contacts, email/phone, default address, map coordinates, store type, delivery enabled, pickup enabled, min order value, max delivery radius (hint; zones authoritative), estimated prep time, SEO fields, status.

### 2.2 Approval lifecycle
`submitted` → `under_review` → `documents_required` → `approved` → `rejected` | `suspended` | `temporarily_closed` | `permanently_closed`.  
History + reasons. Cannot receive customer orders unless `approved` and not suspended/closed.

### 2.3 Branches
Per branch: name, address, lat/long, hours, holidays, staff assignments, inventory, product availability overrides, zone coverage, delivery fees overrides (optional), order capacity, POS terminal link, open/close.  
Checkout uses nearest eligible branch (Order freeze).

### 2.4 Customization
Branding assets, theme color, about, social links, policies (return/shipping text), featured categories, display settings. Multi-language content fields.

### 2.5 Operations
- Manual open/close / busy mode (pause new orders)  
- Temporary closure window  
- Holiday calendar  
- Prep time overrides  
- Capacity (max open orders)  
- Accepting orders schedule  

### 2.6 Analytics
Sales, orders, AOV, bestsellers, ratings, refund/cancel rates, delivery SLA, branch revenue, conversion (gross vs net).

---

## 3. Actors
### Super Admin — cross-tenant store policy/tools (audited).
### Tenant Admin — approve/suspend, zone assign, entitlement oversight, analytics.
### Vendor — CRUD stores/branches within limits; ops toggles.
### Customer — discover open, serviceable stores only.
### Branch manager (role) — branch-scoped ops if permitted.

---

## 4. Automations
Auto-close outside hours; capacity pause; approval notifications; search reindex on publish/suspend; entitlement deny on create.

---

## 5. Database
`stores`, `store_translations`, `store_branches`, `store_hours`, `store_holidays`, `store_zone_assignments`, `store_settings`, `store_approvals`, `store_media`.

---

## 6. APIs
Vendor: store/branch CRUD, ops toggles.  
Customer: list/detail/search by zone.  
Admin: approval, suspend.  
Webhooks: `store.approved`, `store.suspended`.

---

## 7. UI
Shopify-pattern lists; store editor sections; branch manager; hours calendar; approval queue; analytics.

---

## 8. Rules
- Vendor must be approved before store approval if vendor mode = manual (configurable).  
- Branch requires valid coordinates when delivery enabled.  
- Cannot exceed plan max stores/branches.  
- Soft-delete/archive preferred over hard delete when orders exist.

---

## 9–12. Integrations / permissions / reports / tests
Maps geocode; object storage.  
Permissions: `stores.*`, `stores.approve`, `stores.branches.manage`.  
Tests: closed hidden; zone filter; entitlement cap; tenant/vendor IDOR; branch price resolution handoff to Product/Order.

---

## 13. Cross-module
Vendor, Zone, Product, Inventory, Orders, Delivery, Search, CMS, Entitlements, Notifications.

## 14. Deferred
Per-store custom domains; marketplace “recommended store” ranking algorithms depth; franchise hierarchies.
