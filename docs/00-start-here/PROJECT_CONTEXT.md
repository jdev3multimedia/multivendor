# Project context

## Product framing
Build **Vendora**, a **Commerce SaaS Operating System**—not a thin multi-vendor website. Multi-tenant marketplaces with operational depth across catalog, orders, inventory, delivery, money, marketing, notifications, and analytics. See `COMMERCE_SAAS_OS.md`.

**Production design target:** safely support **1,000+ active stores** (path to 5,000+) through capacity modelling and load tests (not marketing claims). Binding prompt: `PRODUCTION_SYSTEM_DESIGN_MASTER_PROMPT.md`. **Frozen architecture:** `../architecture/ARCHITECTURE_DECISIONS_FROZEN.md`.

Local marketplace pattern (Swiggy/Zomato-style): onboard nearby vendors → products → customer orders → **commission and/or vendor subscriptions** → **platform and/or vendor-managed delivery**, multi-category **Business Modules**, multi-tax / multi-currency / multi-language.

## Actor levels (required)
1. **Super Admin** — SaaS platform control (tenants, SaaS plans, global modules, integrations, platform health).
2. **Tenant Admin / Business Owner** — one independent marketplace’s operations.
3. **Vendor** — own store(s), catalog, orders, inventory, earnings.
Plus **Customer** and **Delivery** clients via APIs.

## UI / clients
### Admin (Laravel; Shopify-inspired chrome)
- Super Admin workspace
- Tenant Admin workspace (marketplace owner)
- Vendor panel
Exact shell split (separate apps vs role-scoped workspaces) tracked in OPEN_DECISIONS; functionally three levels are mandatory.

### Storefront & apps
- Storefront (Next.js) + Storefront app — Customer API
- Vendor app — Vendor API
- Delivery Man app — Delivery API (store-configured + platform riders; push on assignment)

## Monetization (required)
- **SaaS subscriptions** (tenants → platform)
- **Vendor/store subscriptions** and/or **order commission** inside marketplaces (both commission and subscription supported; can combine)
- Optional later: customer product subscriptions

## Design & IA
- Admin look: `docs/02-ux/DESIGN_SYSTEM.md`, `ADMIN_UI_PATTERNS.md`
- Module blueprints (all management systems, detailed): `docs/12-module-blueprints/README.md` (freeze before implement)
- Reference UI evidence: Ferdill Cart / 6amMart-style ~3.7 for marketplace ops density

## Hierarchy
**Platform (SaaS) → Tenant (marketplace) → Business Module → Zone → Store/Vendor → Branch → Products/Orders/Delivery**

## Product principles
1. Evidence-backed parity; no invented proprietary claims.
2. Additive improvements; no silent removal of baseline workflows.
3. API-first for storefront and apps; Laravel owns all business rules.
4. Authorization and tenant/module/store scoping are security properties.
5. Modular monolith first.
6. **Workshop-freeze modules** before coding them (`12-module-blueprints`).

## Domain boundaries
Identity, tenancy/SaaS, modules/verticals, zones, vendors/stores/branches, catalog/products, inventory, cart/checkout/orders, payments/ledger/commission/wallets, tax/currency/i18n, subscriptions/entitlements, delivery/dispatch, marketing (ads/coupons/flash/campaigns), CRM, notifications, CMS, search, support, audit/fraud, reports, integrations, white-label, system health.

## Key commerce rule
Multi-vendor carts: one customer checkout → vendor child orders with explicit rules for payment, tax, delivery fees, coupons, cancellations, partial refunds, commission, settlement—freeze in Order Management workshop before implementing checkout.

## Data and money
- MySQL 8.4 LTS (InnoDB, migrations).
- Money: DECIMAL/minor units + **currency code**; never float.
- Multi-tax lines snapshotted on orders; multi-language content with fallbacks.
- Timestamps UTC; display in tenant/user timezone.
