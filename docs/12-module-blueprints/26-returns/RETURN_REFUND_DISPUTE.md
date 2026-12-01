# Module: Return, Refund & Dispute Management

- Status: **frozen**
- Frozen date: 2026-11-05
- Depends on: Frozen Orders, Payments (allocation refund + commission reversal), Inventory dispositions, Delivery (optional pickup), Notifications, Support
- Separate from: pre-fulfilment **cancel/reject** (Order freeze)

---

## Frozen decision summary

| Topic | Decision |
|-------|----------|
| When | After suborder is **delivered** (or pickup completed). Before that, use cancel/reject, not return |
| Window | Default **7 days** after delivered; Tenant-configurable 0–30; digital/services default **non-returnable** unless policy says otherwise |
| Approval | Vendor reviews first; **Tenant Admin** can override. Default **no auto-approve** |
| Who funds refund | Follow line **discount funding + payment allocation** already snapshotted; reverse commission proportionally |
| Refund destination | Online → original method; COD collected → wallet or recorded cash refund (Tenant default **original/cash record**); uncollected COD → cancel COD only |
| Inventory | Disposition required: `restock`, `damaged`, `discard`. Restock only after inspection received |
| Return logistics | Optional delivery pickup job; else customer drop-off / vendor instructions |
| Partial | Line-item and quantity partial returns allowed; refund ≤ remaining captured allocation |
| Disputes | If vendor and customer disagree, open **dispute**; Tenant Admin decides; may link a support ticket |
| Chargebacks | Payment freeze still owns gateway disputes; this module owns customer/vendor operational disputes |

---

## 1. Overview
Post-delivery corrections: return requests, inspections, refunds, and disputes. Money posts only through the Payment ledger. Fulfilment status stays separate from refund status.

---

## 2. Subfeatures

### 2.1 Return request
Customer (or Admin on behalf) submits: suborder, lines/qty, reason code, condition, photos, preferred method (pickup/drop-off).  
Statuses: `requested` → `vendor_review` → `approved` | `rejected` → `pickup_scheduled` → `received` → `inspected` → `completed` | `closed`.

Reason codes (launch): damaged, wrong item, not as described, quality, changed mind (policy may disallow refund for changed mind), other.

### 2.2 Vendor / admin review
Vendor must respond within Tenant SLA (default **48 hours**) or ticket auto-escalates to Tenant Admin. Rejection requires reason. Admin can approve, reject, or request more evidence.

### 2.3 Inspection & stock
On `received`, staff records condition. Only `restock` creates an inventory movement back to the fulfilling branch. Damaged/discard do not increase sellable stock.

### 2.4 Refund execution
On inspection complete (or policy skip-inspection for non-physical): create refund against **payment allocation** for eligible amount (item + proportional tax; delivery fee refund only if Tenant policy or fault is vendor/platform).  
Reverse commission and discount funding per Payment freeze.  
Customer notified. Parent payment rolls up to `partially_refunded` / `refunded`.

### 2.5 Disputes
Opened by customer or vendor: subject, evidence, related return/order.  
Statuses: `open` → `vendor_response` → `admin_investigation` → `resolved` | `rejected`.  
Resolution may: uphold refund, deny, partial refund, or warning to vendor. Financial adjustments are ledger reversals, never silent balance edits.

---

## 3. Actors
### Customer — request return/dispute; track status.  
### Vendor — review own suborders only; respond.  
### Tenant Admin — override, SLA breach, final dispute decision, refund approve if above vendor limit.  
### Delivery — return pickup assignment only.  
### Super Admin — audited cross-tenant exception tools only.

---

## 4. Automations
SLA escalate to Admin; notification events; refund job after approve+inspect; stock movement on restock; link to Support if customer replies on dispute.

---

## 5. Database
`return_requests`, `return_request_items`, `return_inspections`, `disputes`, `dispute_messages`, `dispute_evidence`. Link `refunds` / `refund_allocations` owned by Payment module.

---

## 6. APIs
Customer: create/list/detail return & dispute.  
Vendor: review queue.  
Admin: override, resolve dispute, trigger refund.  
Delivery: pickup job subset.

---

## 7. UI
Shopify-pattern queues (returns, disputes); detail with evidence, timeline, refund preview (server-calculated).

---

## 8. Rules
- Cannot return more qty than delivered minus already returned.  
- Cannot refund more than remaining captured allocation.  
- Non-returnable categories/products flagged by Admin are blocked.  
- Tenant/vendor IDOR forbidden.

---

## 9–13.
Integrations: storage for evidence, notifications, delivery assignment, payment refund adapter.  
Permissions: `returns.view|review|override`, `disputes.resolve`, `finance.refund.approve`.  
Tests: window expiry; partial qty; commission reversal; restock vs discard; vendor cannot see other vendor returns.

## 14. Deferred
Auto-approve under amount threshold; instant refund before inspection; cross-border customs returns.
