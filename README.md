# Commerce SaaS Operating System — Cursor Project Blueprint

Documentation-first starter for a **multi-tenant Commerce SaaS OS**: Super Admin → Tenant marketplaces → Vendors, with local multi-category marketplace ops (commission + subscriptions, platform/vendor delivery, multi-tax/currency/language).

## Important scope note
This repository holds specifications, Cursor instructions, architecture, phase plans, and starter config. It is **not** a finished production marketplace and is not a verified clone of any proprietary product.

## Start here
1. `docs/00-start-here/PROJECT_CONTEXT.md`
2. `docs/00-start-here/COMMERCE_SAAS_OS.md`
3. `docs/00-start-here/PRODUCTION_SYSTEM_DESIGN_MASTER_PROMPT.md` — 1,000+ store production design (binding)
4. `docs/architecture/ARCHITECTURE_DECISIONS_FROZEN.md` — **foundational architecture frozen**
5. `docs/architecture/SYSTEM_DESIGN_ASSESSMENT.md` — assessment (updated)
6. `docs/00-start-here/DOCS_FIRST_POLICY.md` — **docs before feature code**
7. `docs/12-module-blueprints/README.md` — management module freezes
8. `docs/00-start-here/OPEN_DECISIONS.md`
9. `AGENTS.md`

## Scale posture
Designed for **1,000+ stores** with workload model + load-test evidence. Do not claim production readiness without gates.

## Current focus
Freeze detailed management scopes (Store, Vendor, Subscription, Zone, Module, Delivery, Reports, Settings, Integrations, Ads, Coupons, Flash Sales, Users, Notifications, …). Application coding is paused unless explicitly resumed for a frozen vertical slice.

## Actor levels
Super Admin · Tenant Admin · Vendor · Customer (web/app) · Delivery Man (app)

## Clients
- Admin workspaces (Laravel, Shopify-inspired UI)
- Storefront (Next.js) + Storefront / Vendor / Delivery apps (API-backed)
- API map: `docs/04-architecture/CLIENT_APPS_AND_APIS.md`

## Tech direction
Laravel + MySQL 8.4 + Redis · Next.js storefront · React Native/Expo apps · OpenAPI · Meilisearch · S3-compatible storage · Docker/Nginx

## Non-negotiable
No feature parity claims without evidence. No trusting client prices/taxes/commissions. Enforce tenant isolation server-side. Do not invent business rules for unfrozen modules.
