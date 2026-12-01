# Commerce SaaS Operating System

## Product framing (approved direction)
This is **not** “just a multi-vendor ecommerce website.” It is a **Commerce SaaS Operating System**: multi-tenant marketplaces with full operational depth—admin, vendor, customer, delivery, money, inventory, marketing, and automation—connected as one business ecosystem.

Local marketplace behavior (Swiggy/Zomato-style: nearby vendors, commission, platform and/or vendor delivery, multi-category modules) runs **inside** each tenant marketplace. Super Admin sells and governs the SaaS platform that hosts those marketplaces.

## Three actor levels (required)

| Level | Who | Controls |
|-------|-----|----------|
| **1. Super Admin** | Platform operator / staff | Entire SaaS: tenants, SaaS plans/billing, global modules, integrations defaults, platform analytics, security, system health |
| **2. Tenant Admin / Business Owner** | Independent marketplace owner + staff | One marketplace: vendors, stores, zones, catalog ops, orders, delivery config, marketing, tenant settings, customers |
| **3. Vendor** | Seller / store staff | Own store(s), products, inventory, orders, staff, earnings |

Customers and delivery partners use Storefront / apps against the **same Laravel business logic** via Customer and Delivery APIs.

## Dual subscription layers (required)
1. **SaaS subscriptions** — tenants pay Super Admin (plans, entitlements, limits, white-label features).
2. **Vendor/store subscriptions** — vendors pay the tenant marketplace (and/or platform) with commission interaction as already specified.
3. Optional later: **customer product/service subscriptions** sold by vendors (capability-gated).

## Dual monetization (still required)
Commission and/or vendor subscriptions inside a marketplace; SaaS plan billing for tenants.

## Module design standard
Every module is specified operationally—not as a CRUD list:

- What Super Admin can do
- What Tenant Admin can do
- What Vendor can do
- What Customer / Delivery experiences
- What happens automatically (jobs, events, reminders)
- Which database records are created
- Which APIs are required
- How the module interacts with others

Canonical inventory and workshop process: `docs/12-module-blueprints/` (full detailed blueprints for all management systems; see `README.md` index).

Admin navigation is the ten groups in `docs/02-ux/PLATFORM_PANEL_NAVIGATION.md`: Product, Order, Store & Vendor, Inventory, Payment & Finance, SaaS/Subscription/Modules, Zone & Delivery, Marketing & Customer, Users/Notifications/Integrations, and Reports/Settings/System Operations.

## Implementation rule
**Do not implement all modules at once.** Freeze specifications workshop-by-workshop, starting with **Product Management**, then Order Management, then Store & Vendor, etc. Phases in `docs/11-phase-wise-development/` consume frozen blueprints—they do not invent business rules.
