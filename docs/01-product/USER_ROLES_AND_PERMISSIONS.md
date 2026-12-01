# Roles and permissions

Define permissions as granular actions, not only broad role names.

## Actor levels
| Level | Roles (candidates) |
|-------|--------------------|
| Super Admin | Platform super admin, platform ops, platform finance |
| Tenant Admin | Tenant owner, tenant administrator, tenant support/ops/finance staff |
| Vendor | Vendor owner, vendor manager/staff (store manager, order manager, inventory manager, accountant, marketing) |
| End users | Customer, delivery partner |
| Shared | Support agent (scoped), finance operator (scoped) |

## UI / app binding
- Super Admin workspace — platform SaaS controls
- Tenant Admin workspace — one marketplace
- Vendor panel + Vendor app — store scope
- Storefront web/app — customer
- Delivery Man app — delivery partner (platform and/or store-configured)

## Permission format
Examples: `catalog.products.approve`, `orders.refund.approve`, `finance.payouts.release`, `tenants.settings.update`, `saas.plans.manage`.

## Rules
- Deny by default.
- Authorize every server-side operation with tenant/store scope.
- Separate request vs approve for payouts/refunds.
- Sensitive actions: audit (+ step-up auth where required).
- Entitlements from SaaS plan and vendor subscription enforced in Laravel, not only UI hiding.
- Document inheritance in a reviewed matrix before Phase 03 completion.
