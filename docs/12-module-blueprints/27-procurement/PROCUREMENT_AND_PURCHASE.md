# Module: Inventory Procurement & Purchase Management

- Status: **frozen**
- Frozen date: 2026-11-05
- Depends on: Inventory movements, Stores/Branches, Vendors
- Optional module. Default **off**. Not required to sell online

---

## Frozen decision summary

| Topic | Decision |
|-------|----------|
| Who | Vendor manages suppliers for their branches. Tenant Admin can view |
| Flow | Supplier → purchase order → approval → goods received → inventory movement `purchase_receipt` |
| Approval | PO above Tenant threshold (default **0** = all POs) needs a second user on that vendor |
| Receiving | Partial receipt allowed. Received qty cannot exceed ordered qty remaining |
| Cost | Receipt stores unit cost. It does not change the customer selling price |
| Supplier payment | **Record-only** at launch (mark bill paid). No supplier payout rail and no double-entry AP beyond the inventory cost note |
| Adjustments | Still the Inventory module. Procurement does not silently edit on-hand |
| Expiry | Optional lot/expiry fields on receipt when the vertical capability is on |

---

## 1. Overview
Replenishment for grocery and retail branches. Selling stock still comes only from inventory movements.

---

## 2. Subfeatures
Supplier profile; PO lines (SKU, qty, expected cost); submit; approve/reject; receive; print; history.

---

## 3. Actors
Vendor purchaser: create and receive.  
Vendor approver: approve.  
Tenant Admin: read-only across vendors in the tenant.  
Customer: no access.

---

## 4–8.
DB: `suppliers`, `purchase_orders`, `purchase_order_lines`, `goods_receipts`, `goods_receipt_lines`.  
Receipt posts `inventory_movements` in one transaction.  
UI: PO list, receive screen.

---

## 9–14.
Permissions: `procurement.suppliers.manage`, `procurement.po.create|approve|receive`.  
Tests: over-receipt rejected; unapproved PO cannot be received; receipt increases on-hand once; tenant/vendor isolation.  
Deferred: supplier bank payouts, landed-cost allocation, automatic reorder points.
