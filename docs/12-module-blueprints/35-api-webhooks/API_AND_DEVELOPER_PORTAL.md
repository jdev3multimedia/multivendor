# Module: API Management & Developer Portal

- Status: **frozen**
- Frozen date: 2026-11-05
- Depends on: Auth, Entitlements, Audit, OpenAPI conventions
- First-party apps are in scope. A public third-party marketplace of apps is **later**

---

## Frozen decision summary

| Topic | Decision |
|-------|----------|
| Audiences | `/api/v1/customer`, `/vendor`, `/delivery`, `/platform` as in `CLIENT_APPS_AND_APIS.md` |
| Auth | Token for apps (Sanctum or equivalent chosen at implementation). Session for admin web. No shared admin cookie on mobile |
| Partner keys | Tenant API keys **only if the plan includes API access**. Keys are hashed; the secret is shown once |
| Public portal | **No** open developer signup at launch. Entitled Tenant Admins see docs and keys inside the admin |
| Rate limit | Default **120 requests/minute** per token, stricter on auth and checkout. Platform can lower it |
| Idempotency | Required on checkout confirm, pay, refund, payout release (already frozen) |
| Webhooks | Tenant may register HTTPS endpoints for: `order.created`, `suborder.updated`, `payment.captured`, `payment.failed`, `refund.completed`, `product.updated`, `inventory.changed` |
| Signing | HMAC SHA-256 of the raw body with the endpoint secret. Retries: 5 attempts with backoff. Replay available to Tenant Admin for 7 days |
| Versioning | Breaking changes only under a new `/vN`. Additive fields allowed in v1 |
| Sandbox | Test mode uses the same API with test gateway keys. No separate public sandbox host at launch |

---

## 1. Overview
Stable contracts for the storefront, vendor app, and delivery app, plus plan-gated webhooks for a tenant’s own systems.

---

## 2. Subfeatures
Key create/revoke; usage counters; webhook endpoint CRUD; delivery log; failed queue; signed replay; link to OpenAPI files under `openapi/`.

---

## 3. Actors
First-party apps: customer, vendor, delivery tokens.  
Tenant Admin: keys and webhooks when entitled.  
Super Admin: platform tokens and global rate limits.  
Vendors do not create platform-wide keys.

---

## 4–8.
DB: `api_tokens` (hash only), `webhook_endpoints`, `webhook_deliveries`.  
Secrets never returned after create and never written to audit payloads.  
Disable a token immediately on revoke.

---

## 9–14.
Permissions: `api.tokens.manage`, `webhooks.manage`.  
Tests: revoked token 401; webhook signature mismatch not retried as success; replay does not double-post money (consumers must be idempotent); tenant A cannot list tenant B endpoints.  
Deferred: OAuth app marketplace, public docs site, per-endpoint pricing.
