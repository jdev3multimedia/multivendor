# Module: Third-Party APIs & Integrations Management

- Status: **frozen**
- Frozen date: 2026-11-04
- Depends on: Settings, Secrets storage, Webhooks, Entitlements
- Rule: **Adapters only** — domain modules never import provider SDKs directly

---

## Frozen decision summary — launch providers

| Area | Launch default | Notes |
|------|----------------|-------|
| Payments | Razorpay, Stripe, COD | Payment freeze |
| WhatsApp | Meta Cloud API | First-class notifications |
| SMS | MSG91 **or** Twilio (Tenant picks one primary) | Abstraction required |
| Email | Amazon SES (preferred) / SMTP fallback | |
| Maps | Google Maps Platform **or** Mapbox | Distance, geocode, zone draw |
| Push | Firebase FCM | Customer, Vendor, Delivery apps |
| Search | MySQL FTS first; Meilisearch when scale needs | Rebuildable index |
| Storage | S3-compatible (AWS S3 or Cloudflare R2) | Signed URLs for private |
| Errors | Sentry | |
| Analytics | GA4 (storefront) optional | |
| Realtime | Laravel Reverb when needed | Dispatch/tracking |
| CDN/WAF | Cloudflare recommended | Ops, not app code |

### Common controls (every integration)
Enable/disable; encrypted credentials; test connection; sandbox/live; webhooks; error logs; retries; usage counters; rotation; **platform default** vs **tenant override** (tenant override entitlement-gated; payments tenant-own keys **not** at launch).

### Reference IA mapping
System Management → 3rd Party & Configurations: 3rd Party, Firebase Notification, Payment Setup, Analytics Script, AI Setup (**config-only**; no autonomous money AI).

---

## 1. Overview
Replaceable provider layer for payments, messaging, maps, storage, search, push, observability.

---

## 2. Subfeatures
Provider registry; credential forms; webhook endpoint manager; delivery logs; circuit breaker / disable flag; health status on System Health dashboard.

---

## 3–14.
Super Admin: platform credentials. Tenant Admin: entitled overrides (SMS sender, WhatsApp WABA, maps key if allowed).  
DB: `integrations`, `integration_credentials` (encrypted), `integration_webhook_logs`.  
Tests: secret never in API responses/logs; disable stops sends; adapter swap without order code change.  
Deferred: shipping carriers, accounting sync, Meta Pixel CAPI depth, AI features beyond config stub.
