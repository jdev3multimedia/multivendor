# Tenant isolation

## Rules
- Resolve tenant from trusted host/domain mapping and authenticated membership.
- Never authorize using client-supplied `tenant_id` alone.
- Scope ORM queries, jobs, cache keys, search filters, signed URLs, exports, reports.
- Super Admin cross-tenant access: explicit permission + audit.
- Adversarial automated tests for every major resource (IDOR / cross-tenant).

## Data classification
Platform-global vs tenant-owned vs vendor-owned — maintain checklist as schema grows.

See also: `../03-modules/MULTI_TENANCY.md`, production master prompt §7.
