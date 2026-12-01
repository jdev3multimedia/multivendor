# System architecture

## Initial topology
A modular Laravel monolith owns domain logic, database access, admin interfaces, API endpoints, queue jobs and webhooks. A separate Next.js app renders the customer storefront and consumes versioned Laravel APIs. Mobile clients later consume the same API contracts.

## System shape
Commerce SaaS Operating System. Domain hierarchy: **Platform → Tenant → Business Module → Zone → Store/Vendor → Branch**.

## Approved actor surfaces
- **Super Admin** workspace (Laravel): SaaS tenants, plans, global modules, platform health.
- **Tenant Admin** workspace (Laravel): one marketplace’s operations.
- **Vendor** panel (Laravel) + Vendor app.
- **Storefront** (Next.js) + Storefront app; **Delivery Man** app.
- Shell split (separate apps vs role workspaces) is an open UI decision; all three admin levels are required functionally.

## Laravel module boundaries
Identity, PlatformConfig, BusinessModules, Zones, Vendor, Store, Catalog, Inventory, Cart, Checkout, Orders, Payments, Ledger, Tax, Currency, I18n, VendorSubscriptions, Delivery, Marketing, Support, Reporting, Integrations/Addons, Audit.

## Cross-cutting standards
Request validation, policies, domain services/actions, API resources, events/listeners, jobs, structured logs, metrics, tracing, error taxonomy and API versioning.

## Avoid
- Business rules in controllers or frontend components.
- Direct database access from storefront.
- Duplicate business logic in multiple clients.
- Premature microservices.
- Synchronous external API calls in critical checkout transactions.
