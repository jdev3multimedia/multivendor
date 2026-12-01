# Module: Notification & Reminder Management

- Status: **frozen**
- Frozen date: 2026-11-04
- Depends on: Users, Integrations (FCM, SES, SMS, WhatsApp), Orders, Delivery, Subscriptions, Inventory, Support
- Rule: Domain modules **emit events**; this module sends — no ad-hoc provider calls from Orders/etc.

---

## Frozen decision summary

| Topic | Decision |
|-------|----------|
| Channels launch | In-app, Push (FCM), Email, SMS, WhatsApp |
| Templates | Multi-language; validated `{{variables}}`; per event+channel |
| WhatsApp | First-class Meta Cloud API; marketing only with opt-in + approved templates |
| Automations | Supported at launch for: abandoned cart, subscription reminders, low stock, assignment pending, review request |
| Retries | Channel-specific backoff; dead-letter after max attempts |
| Preference center | Customer/vendor/delivery can opt out of non-transactional channels |
| Transactional | Order/payment/delivery transactional messages **cannot** be fully opted out (legal minimum may still apply by jurisdiction) |
| Logging | Persist send attempts + provider ids; no PII over-logging |

---

## 1. Overview
Central communication engine: events → templates → channels → delivery → analytics.

---

## 2. Subfeatures

### 2.1 Channels
In-app, push, email, SMS, WhatsApp, browser (optional later).

### 2.2 Core events (launch minimum)
| Event | Audience |
|-------|----------|
| order.suborder.created | Vendor |
| order.confirmed / paid | Customer |
| order.rejected / cancelled / refunded | Customer (+ vendor as needed) |
| delivery.offered / assigned / status | Delivery / Customer |
| payment.failed | Customer |
| vendor.approved / store.approved | Vendor |
| subscription.trial_ending / past_due | Tenant owner |
| inventory.low_stock | Vendor |
| support.ticket.created | Support staff |
| payout.paid | Vendor |

### 2.3 Templates
CRUD; locale variants; preview; versioning optional.

### 2.4 WhatsApp
WABA config; template sync; inbound webhook stub (route to Support later); status webhooks; opt-in/out store.

### 2.5 Automations / reminders
Trigger, delay, conditions, channel, template, frequency cap, active flag. Launch presets listed above.

### 2.6 Analytics
Sent/delivered/failed/read (where available), costs estimate, bounce.

---

## 3–14.
Actors: Tenant Admin manages templates/automations; Super Admin platform defaults.  
DB: `notification_templates`, `notifications`, `notification_deliveries`, `notification_automations`, `communication_consents`.  
Queue pools: `notifications` separate from `critical-payments`.  
Tests: event→send; opt-out respected for promo; WhatsApp without opt-in blocked for marketing; retry idempotency.  
Deferred: full journey builder UI; RCS; voice OTP provider abstraction beyond SMS.
