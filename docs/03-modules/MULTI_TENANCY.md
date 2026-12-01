# Tenancy & SaaS scoping

## Responsibilities
Tenant (marketplace) provisioning and lifecycle, host/domain/white-label mapping, branding, SaaS entitlements/limits, usage metering, suspension, export/deletion, auditability.

Hierarchy: **Platform → Tenant → Business Module → Zone → Store/Vendor → Branch**.

## Customer identity (frozen)
Global authentication identity with **tenant-scoped** customer relationships, loyalty, and order ownership. Vendors cannot access other vendors’ customer data without authorization.

## Actor note
- **Super Admin** operates across tenants (explicit, audited).
- **Tenant Admin** operates inside one tenant.
- **Vendor** operates inside assigned stores of a tenant.

## Required safeguards
- Tenant context from authenticated identity or validated host/domain mapping—never raw client `tenant_id` alone.
- Every tenant-owned record has explicit tenant relationship or tenant-scoped parent.
- Platform-global records classified as global (languages defaults, adapter registry, etc.).
- Policies/services enforce boundaries; jobs carry validated tenant context.
- Cache, storage paths, search indexes, exports, logs are tenant-aware.
- Cross-tenant access tests mandatory.
- Disabling modules must not delete historical commerce data.

## Decisions
Launch default **accepted**: shared MySQL + `tenant_id` with strict scopes. DB-per-tenant later for large/regulated tenants if required.
