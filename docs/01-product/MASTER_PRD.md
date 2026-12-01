# Master Product Requirements Document

## Goal
Deliver a reliable, secure **Commerce SaaS Operating System**: Super Admin sells/operates the platform; Tenant Admins run independent multi-category marketplaces; Vendors sell; Customers and Delivery partners use web/apps—all against a Laravel source of truth, Next.js storefront, and versioned APIs.

## Outcomes
- Super Admin manages tenants, SaaS subscriptions, modules/entitlements, global integrations, and platform analytics.
- Tenant Admin runs one marketplace: vendors/stores, zones, catalog moderation, orders, delivery config, marketing, finance views, settings.
- Vendors manage store ops, products, inventory, orders, staff, earnings (commission + optional vendor subscription).
- Customers discover nearby multi-category offers, checkout (incl. multi-vendor split), pay, track.
- Delivery partners (platform or store-configured) receive push assignments and complete deliveries.
- Multi-tax, multi-currency, multi-language throughout.
- Modules specified operationally and frozen before build (`docs/12-module-blueprints/`).

## Clients
- Super Admin + Tenant Admin + Vendor admin UIs (Shopify-inspired)
- Storefront (Next.js) + Storefront app
- Vendor app + Delivery Man app

## Functional scope
Module blueprints (source of operational truth) + phase roadmap for delivery sequencing.

## Quality attributes
Security, tenant isolation, money/inventory correctness, accessibility, observability, recoverability, performance, maintainability, testability.

## Out of scope until approved
Unverified proprietary parity claims; unsupported split settlements; regulated pharmacy without compliance; autonomous AI money decisions; premature microservices; implementing unfrozen module blueprints.

## Success measures
- Frozen modules have evidence-backed implementation status.
- No unresolved critical/high security findings at release.
- Critical journeys E2E green; cross-tenant isolation tests green.
- Ledger reconciles to providers; backup restore meets RPO/RTO.
