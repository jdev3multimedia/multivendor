# Module: Module Management (Business / capability modules)

- Status: **frozen**
- Frozen date: 2026-11-04
- Depends on: Tenancy, Subscriptions/entitlements
- Distinct from: Product **types** and Admin **categories** (Product freeze)

---

## Frozen decision summary

| Topic | Decision |
|-------|----------|
| Purpose | Enable vertical/capability packs per tenant (Food, Grocery, Pharmacy, Parcel, POS, Delivery, Loyalty, Wallet, Ads, Analytics, …) |
| Context switcher | Platform/Tenant admin ops UI scopes by active business module when relevant |
| Dependencies | Cannot enable module without required dependencies + entitlement |
| Disable | Soft disable — **no data deletion**; historical orders remain |
| Config | Each module has settings schema (e.g. Food prep/add-ons) |
| Launch registry | Ecommerce, Food, Grocery/Supermarket, Electronics, Beauty, Pharmacy (compliance gate), Parcel, Household + capability modules Delivery, POS (later), Ads, Loyalty (later) |

---

## 1. Overview
Registry of installable business capabilities and verticals; plan-gated; configurable; safe deactivation.

---

## 2. Subfeatures
Registry metadata (id, name, version, deps, permissions, verticals, plan compatibility); global/tenant enable; dependency checks; per-module settings UI; Modules list (reference IA); admin context switcher.

---

## 3–14.
Super Admin: registry + global flags. Tenant Admin: enable entitled modules + settings.  
DB: `modules`, `module_versions`, `tenant_modules`, `module_settings`, `module_dependencies`.  
APIs: list/toggle/config; internal `ModuleGate`.  
Tests: dependency refusal; data retained after disable; plan restriction.  
Pharmacy: enable only after compliance decision (OPEN).  
Deferred: third-party plugin marketplace / system addons store.
