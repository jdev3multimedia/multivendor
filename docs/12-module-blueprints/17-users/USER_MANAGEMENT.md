# Module: User Management

- Status: **frozen**
- Frozen date: 2026-11-04
- Depends on: Auth (Phase 03), RBAC, Tenancy, Audit, Customer identity architecture freeze
- Apps: all panels + Customer/Vendor/Delivery auth

---

## Frozen decision summary

| Topic | Decision |
|-------|----------|
| Identity | **Global auth user**; memberships bind to tenant/vendor/roles (Architecture freeze) |
| Privileged MFA | **Required** for Super Admin; required for Tenant Admin finance/refund/payout roles |
| Registration | Email and/or phone+OTP; password; admin-created; invite-based staff |
| Social login | **Later** (schema-ready) |
| Roles | Custom roles with granular permissions; deny by default |
| Customer PII | Vendors see only what’s needed for their suborders |
| Deletion | Soft-delete + data export request workflow (privacy); hard delete per retention policy |
| Sessions | Revocable; device list for privileged users |

---

## 1. Overview
Identity, membership, roles, profiles, customer admin tools, activity hooks to Audit.

---

## 2. Subfeatures
User types (platform/tenant/vendor/customer/delivery/support/finance); registration/verification; profiles (language, timezone); RBAC; account lifecycle; customer groups hooks; activity events; login history.

### Example vendor roles
Store Manager, Order Manager, Inventory Manager, Accountant, Marketing — Accountant ≠ payout release without permission.

---

## 3–14.
DB: `users`, `user_profiles`, roles/permissions tables, `tenant_memberships`, `vendor_memberships`, `sessions`, `otp_challenges`.  
APIs per audience. UI: users, roles matrix, invites.  
Tests: privilege escalation, tenant isolation, MFA enforce, vendor PII minimization.  
Deferred: social login, passkeys, SCIM.
