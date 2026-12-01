# Module: Support Ticket & Helpdesk

- Status: **frozen**
- Frozen date: 2026-11-05
- Depends on: Users, Orders, Payments, Notifications, Returns/Disputes (optional link)
- Channels: in-app + email at launch; WhatsApp inbound → ticket is **phase 2**

---

## Frozen decision summary

| Topic | Decision |
|-------|----------|
| Who can open | Customer, vendor, delivery partner, tenant staff, platform staff |
| Scope | Ticket belongs to **one tenant**; platform staff see cross-tenant only with audited permission |
| First response SLA | Default **24 hours** (Tenant-configurable); priority `urgent` = **4 hours** |
| Routing | Payment → finance queue; delivery → delivery queue; vendor onboarding → vendor success; else general |
| Visibility | Customer sees public replies only; internal notes hidden |
| CSAT | Optional survey on close |
| Omnichannel | WhatsApp message intake **not** day-1; staff may paste WhatsApp context manually |
| Escalation | Unanswered past SLA → escalate priority + notify department lead |

---

## 1. Overview
Operational helpdesk for marketplace issues, linked to orders/payments/vendors when relevant. Not a replacement for returns or payment disputes, but can reference them.

---

## 2. Subfeatures

### 2.1 Ticket
Number, subject, description, category, priority (`low|normal|high|urgent`), requester, related order/suborder/payment/vendor, attachments, department, assignee, status.

### 2.2 Lifecycle
`open` → `assigned` → `in_progress` → `waiting_customer` | `waiting_vendor` → `escalated` → `resolved` → `closed` → `reopened`.

### 2.3 Desk tools
Public reply, internal note, attachments, assign/transfer, departments, canned responses, tags, SLA clocks, CSAT.

### 2.4 Automation
Category routing rules above; SLA breach escalation; notification on reply/assign.

---

## 3. Actors
Customer/vendor/delivery: create and reply on own tickets.  
Tenant support: full tenant queue.  
Super Admin / platform support: cross-tenant with audit.  
Vendors never see other vendors’ tickets.

---

## 4–8.
DB: `support_departments`, `support_tickets`, `support_messages` (`visibility=public|internal`), `support_attachments`, `canned_responses`.  
APIs: create/list/reply per audience; admin assign.  
UI: Shopify-style ticket list, filters, detail thread.  
Rules: attachment allowlist; max size; no secret fields in messages logged to public analytics.

---

## 9–14.
Notifications for new/reply/SLA.  
Permissions: `support.tickets.view|reply|assign|internal_note|manage_departments`.  
Tests: internal note not in customer API; SLA escalation; tenant isolation; routing by category.  
Deferred: WhatsApp auto-intake, voice, live chat widget, AI auto-reply that changes refunds.
