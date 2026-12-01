# Module: Audit Logs & Activity Management

- Status: **frozen**
- Frozen date: 2026-11-05
- Depends on: All mutating admin and money modules
- Store is append-only. No update or delete of events in application code

---

## Frozen decision summary

| Topic | Decision |
|-------|----------|
| What | Security and business actions, not every page view |
| Required events | Login success/failure, role/permission change, vendor/product approve or reject, price change, order cancel, refund approve, payout release, wallet adjustment, module enable/disable, domain/branding change, integration credential change, settings change, export download |
| Fields | Actor user id, tenant id (nullable for platform), action, entity type, entity id, before/after **allowlisted** fields, timestamp UTC, IP, user agent, correlation id |
| Secrets | Never store passwords, MFA seeds, API secrets, PAN, or full webhook signatures |
| Retention | Admin/security events **24 months**. Finance-linked events **7 years**. Then archive or delete by policy job |
| Who can read | Tenant Admin: own tenant. Super Admin: all, access itself audited. Vendors: none |
| Tamper | DB permissions deny UPDATE/DELETE for the app role on this table |

---

## 1. Overview
An accountability trail for operators. It explains who changed money, access, or catalog. It is not a product analytics stream.

---

## 2. Subfeatures
Write on domain events after commit (outbox if the write must not roll back the business transaction). Filterable viewer. Export for compliance (audited).

---

## 3. Actors
Super Admin and Tenant Admin (scoped). No customer or vendor UI.

---

## 4–8.
DB: `audit_events` (big serial, json before/after). Index `(tenant_id, created_at)`, `(entity_type, entity_id)`.  
API: `GET /platform/audit-events` paginated.  
UI: Shopify-style table, date and action filters.

---

## 9–14.
Tests: secret keys stripped; tenant A cannot read tenant B; payout release writes a row; failed login writes a row without password.  
Deferred: shipping audit to an external WORM store, customer-visible activity log.
