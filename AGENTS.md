# Instructions for AI coding agents

You are working on **Vendora**, a Commerce SaaS Operating System designed for **1,000+ stores** with measured capacity (not claimed). Treat `/docs` as the product contract.

## Binding production design
- Read `docs/00-start-here/PRODUCTION_SYSTEM_DESIGN_MASTER_PROMPT.md`.
- Foundational architecture is **frozen** (`ARCHITECTURE_DECISIONS_FROZEN.md`).
- **Docs-first:** See `docs/00-start-here/DOCS_FIRST_POLICY.md`. Do not implement feature code for unfrozen management modules. Prefer deepening/freezing blueprints (Store, Vendor, Subscription, Zone, Module, Delivery, Reports, Settings, Integrations, Ads, Coupons, Flash Sales, Users, Notifications, …).
- Frozen commerce core: Product, Order, Payment & Ledger, Inventory reservation.
- Honor frozen money/order/catalog rules when documenting dependent modules.
- Assessment: `SYSTEM_DESIGN_ASSESSMENT.md`.
- Optimise for correctness, tenant isolation, diagnosability and recovery before feature velocity.
- Do not claim production readiness or guaranteed scale without test evidence.

## Before changing code
- Read `docs/00-start-here/PROJECT_CONTEXT.md` and `COMMERCE_SAAS_OS.md`.
- Prefer a **frozen** module blueprint under `docs/12-module-blueprints/`; Product Management is frozen (SKU-per-vendor, launch types, moderation, branch pricing, discount funding → commission).
- Read the relevant phase specification and architecture docs under `docs/architecture/`.
- Inspect the repository and tests; do not assume apps exist.
- Check `docs/04-architecture/MODULE_DEPENDENCY_MAP.md`.
- Ask before inventing rules that affect money, isolation, tax, delivery or legal ownership.

## Architecture constraints
- Laravel is the sole source of truth for business rules and persistent data.
- Next.js storefront communicates with Laravel through versioned APIs only.
- Actor levels: Super Admin, Tenant Admin, Vendor; plus Customer and Delivery apps/APIs (`CLIENT_APPS_AND_APIS.md`).
- Delivery Man APIs must support store-configured riders and push notifications for order offers/assignments.
- Do not implement unfrozen blueprint modules beyond explicit task scope.
- Admin/vendor interfaces live in the central Laravel application unless an approved architecture decision changes this.
- MySQL is the primary relational database. Use InnoDB and migrations.
- Redis is for cache, queues, rate limiting, and ephemeral coordination—not the system of record.
- Never connect browser code directly to MySQL.
- Do not duplicate pricing, inventory, commission, payment, order, or subscription logic in the frontend.

## Scoping and security
- Determine module/zone/store (and any future instance) context from authenticated server-side identity or validated host mapping; never trust client-supplied scope IDs alone.
- Apply authorization in policies/services and query boundaries, not merely by hiding UI.
- Super-admin elevated/cross-scope access must be explicit, audited, and permission-gated.
- Prevent insecure direct object references and cross-module/store data leakage.
- Hierarchy: Platform → Business Module → Zone → Store/Vendor.
- Keep secrets out of source control. Use `.env.example` with placeholders only.
- Validate inputs server-side; use allowlists for uploads and webhooks.
- Verify payment webhooks cryptographically and make handlers idempotent.

## Implementation rules
- Work one approved phase at a time.
- Break phases into small, reviewable tasks.
- Add migrations, validation, policies, API resources, tests, and docs with each feature.
- Use decimal/fixed precision for money; never floating point. Money always carries a currency code. Support multi-tax, multi-currency, and multi-language per `TAX_CURRENCY_I18N.md`.
- Use database transactions and appropriate row locks for inventory, checkout, ledger, and settlement operations.
- Use idempotency keys for retryable financial/order operations.
- Do not use fake data as production functionality. Clearly label seed/demo data.
- Preserve existing behavior; add regression tests before changing shared workflows.
- Avoid premature microservices. Start with a modular monolith and clear module boundaries.

## Definition of done
A feature is not done until its happy path, failure paths, authorization, tenant isolation, validation, observability, tests, and documentation are covered. At phase end, produce a report using `docs/11-phase-wise-development/PHASE_COMPLETION_REPORT_TEMPLATE.md`.
