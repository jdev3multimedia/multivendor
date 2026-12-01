# Module: Order Management

- Status: **frozen**
- Frozen date: 2026-11-04
- Product: Vendora
- Depends on: Frozen Product Management, Frozen Architecture Decisions, Inventory, Tax, Currency, Zones, Stores/Branches, Payments adapters, Delivery, Coupons/Flash, Notifications, Users
- Enables: Delivery assignment, Commission/settlement, Refunds/disputes, Analytics, Support
- Constraints: `docs/architecture/ARCHITECTURE_DECISIONS_FROZEN.md`

Changes require a documented product decision.

---

## Frozen decision summary

| Topic | Decision |
|-------|----------|
| Structure | Parent order + vendor **suborders** + linked payment allocations |
| Reservation | Validate at checkout start; **atomic reserve on confirm**; TTL **10 min** (configurable) |
| Delivery fees | Calculated **per fulfilment unit (suborder/branch)**; summed on parent; stored on each suborder |
| Coupons / discounts | Apply at parent; **allocate to lines/suborders** by eligible merchandise share; persist funding (platform/vendor/shared) per line |
| Vendor reject | **Cancel that suborder only**; release its reservation; refund/adjust its payment allocation; parent remains active if other suborders continue |
| COD multi-vendor | Prefer **split COD per suborder** (rider/vendor collects for that suborder); parent tracks COD total; no cross-vendor cash pooling at launch |
| Tax | Computed and stored **per line / per suborder**; parent shows rollup; invoices primarily **per suborder** (vendor seller) + optional parent receipt |
| Branch selection | **Nearest eligible branch** with stock + zone/serviceability (override: customer pickup branch if offered) |
| MoR | Vendor seller; platform orchestrates payment (legal validation gate unchanged) |

---

## 1. Module overview
Orders cover checkout → fulfilment → delivery → settlement → cancel/return/refund. Customer sees one checkout experience; operations and money run on vendor suborders.

---

## 2. Subfeatures

### 2.1 Identifiers
- Parent: `ORD-P-…` (customer-facing primary reference)
- Suborder: `ORD-S-…` per vendor (optionally per branch fulfilment unit)
- Checkout attempt / idempotency key separate from order numbers

### 2.2 Dashboard & filters
Counters and filters as previously specified (status, vendor, store, branch, payment, zone, source, value, dates). Vendors see **suborders only**.

### 2.3 Creation channels
Web, app, admin, vendor (if permitted), POS, integrations, scheduled. All money server-calculated.

### 2.4 Checkout sequence (frozen)
1. Cart (multi-vendor) — **no** reservation  
2. Start checkout — revalidate price, tax, discount eligibility, stock, branch candidates, serviceability  
3. Confirm checkout — create parent + suborders; **atomic stock reservations**; create payment intent / COD record; start TTL timer  
4. Payment success (or COD accepted) — commit reservations; payment allocation rows; notify vendors  
5. Fail / expire — release reservations; mark payment failed/expired; parent cancelled or abandoned per rules  
6. Late webhook success — reconciliation: if stock still available, commit; else refund/fail with ops alert  

### 2.5 Delivery fee allocation (frozen)
- Fee engine runs **per suborder** (zone, distance, vendor settings, free-threshold against that suborder’s eligible merchandise after its discount share).
- Parent `delivery_fee_total` = sum(suborder delivery fees).
- No equal-split of a single global fee across vendors at launch (avoids unfair allocation).
- Platform-wide “order-level free delivery” campaigns: apply as discount funding against fee lines with explicit funding source.

### 2.6 Coupon / discount allocation (frozen)
- Customer applies coupon at parent checkout.
- Eligibility evaluated per line (vendor/store/category/product rules).
- Discount amount allocated across **eligible lines** proportional to eligible merchandise value (after line sale prices, before tax unless tax-inclusive mode says otherwise).
- Each line stores: discount amount, **funding** (platform / vendor / shared split), commissionable base snapshot (Product §2.11).
- Ineligible vendors/lines get zero coupon share.
- Stacking: follow Marketing stacking policy; server is authority.

### 2.7 Vendor reject / cancel (frozen)
- Vendor may **reject** own suborder (reason required) before ship, per Tenant policy/SLA.
- Effects: suborder → Rejected/Cancelled; reservation released; payment allocation for that suborder refunded or adjusted (online) / COD cancelled for that suborder.
- **Other suborders continue** unless Tenant policy “all-or-nothing checkout” is enabled (default **off**).
- Parent status = aggregate (see §2.9). Customer notified of partial cancellation + refund amount.
- Customer cancel before vendor confirm: cancel suborder(s) requested; same money/stock rules.

### 2.8 COD multi-vendor (frozen)
- Each COD suborder has its own `cod_amount` (merchandise + tax + that suborder’s delivery − that suborder’s discounts).
- Collection: delivery partner or vendor for **that suborder only**.
- Parent shows sum of open COD amounts.
- Settlement: collected COD reconciles to that suborder’s ledger; failed collection → delivery-failed / retry per Delivery module.
- Launch: **do not** support single rider collecting one pooled COD for multiple vendors.

### 2.9 State machines (frozen)

**Separate fields — never one overloaded status:**
- `payment_status` (parent + mirrored allocation status)
- `fulfilment_status` (suborder)
- `delivery_status` (suborder, if delivery)
- `refund_status` (suborder/line)

#### Parent `lifecycle_status` (aggregate)
| Status | Meaning |
|--------|---------|
| pending_payment | Awaiting pay / COD confirm |
| paid | Payment captured or COD accepted |
| partially_fulfilled | Some suborders completed, others open |
| fulfilled | All active suborders delivered/completed |
| partially_cancelled | Some suborders cancelled/rejected, others active/done |
| cancelled | All suborders cancelled before success |
| completed | Terminal success (all done, money settled enough for close) |

#### Suborder `fulfilment_status` happy path
`pending_vendor` → `confirmed` → `processing` → `ready_for_pickup` \| `ready_for_dispatch` → `assigned` → `picked_up` → `out_for_delivery` → `delivered` → `completed`

#### Suborder alternates
`rejected`, `cancelled`, `delivery_failed`, `return_requested`, `return_approved`, `returned`

Vertical modules may hide unused steps (e.g. digital skips delivery) but must map into this enum or documented subset.

#### Payment status (parent)
`initiated` → `pending` → `authorized` → `captured` \| `failed` \| `cancelled` → `partially_refunded` \| `refunded`

### 2.10 Tax & invoices (frozen)
- Tax calculated per line using multi-tax engine; stored on `order_item_tax_lines`.
- Suborder tax = sum(lines); parent tax = sum(suborders).
- **Legal invoice:** per suborder (vendor as seller) by default.
- **Customer receipt:** parent summary PDF/HTML allowed (not a substitute for vendor tax invoice where required).

### 2.11 Branch selection (frozen)
Algorithm at checkout validate/confirm:
1. Filter branches: in service zone for address, open, module enabled, product available, stock ≥ qty.  
2. Rank by distance (maps adapter) then prep-time / capacity.  
3. Pick nearest eligible; if none → line ineligible (block checkout or remove per UX).  
4. Customer-selected pickup branch overrides when fulfilment mode = pickup.  
5. Snapshot `branch_id` on suborder/line; do not silently reassign after confirm without audit + stock re-check.

### 2.12 Order detail & actions
As prior spec; always show funding breakdown, allocations, reservation expiry, parent↔suborder links. Sensitive actions permission + audit gated.

### 2.13 Advanced (in scope for design; phased build OK)
Scheduled, pre-order, partial fulfilment, split shipment, partial cancel/refund, edit before confirm, duplicate, recurring, tracking, POD, disputes.

---

## 3. Actor functionality
### Super Admin — cross-tenant oversight (audited); global defaults.
### Tenant Admin — marketplace ops, refund approvals, reassignment, all-or-nothing policy toggle.
### Vendor — own suborders only; confirm/reject/fulfil.
### Customer — place/track; cancel/return per policy.
### Delivery — assigned suborder jobs only.

---

## 4. Automations
Reservation TTL release job; payment webhook handlers (idempotent); vendor new-order push; reject → refund allocation job; delivery assign timeout; ledger posts on capture/refund; search/analytics projections; review-request trigger after complete.

---

## 5. Database (candidate)
`checkouts`, `checkout_idempotency`, `orders` (parent: `type=parent`), `orders` or `order_suborders` (vendor/branch), `order_items`, `order_item_tax_lines`, `order_discount_allocations` (funding fields), `order_delivery_fee_lines`, `stock_reservations`, `payments`, `payment_allocations`, `order_status_history`, `order_notes`, `shipments`, `returns`, `refunds`, `refund_allocations`.

Money columns: amount + `currency_code`. Snapshots immutable.

---

## 6. APIs
**Customer:** start/confirm checkout, pay, list/detail parent+suborders, track, cancel, return request.  
**Vendor:** suborder list/detail/transitions.  
**Delivery:** assignment subset.  
**Admin:** full ops.  
Webhooks: `order.created`, `suborder.updated`, `order.cancelled`, `refund.*`.  
Idempotency-Key on confirm/pay/refund.

---

## 7. UI pages
Shopify-pattern lists (parent for admin/customer; suborder for vendor); detail with tabs (lines, payment, delivery, refunds, timeline); create order; refund drawer.

---

## 8. Validation & business rules
- Server totals only; never trust client payable.
- Confirm fails if any required line lacks eligible branch/stock.
- Reservation rows match suborder lines; TTL enforced.
- Reject/cancel only from allowed statuses.
- Partial refund ≤ captured allocation; reverse funding/commission via Finance rules.
- Tenant/vendor IDOR forbidden.

---

## 9. Integrations
Payment adapters, maps distance, notifications, invoice PDF, POS channel flag.

---

## 10. Permissions
`orders.view|create|confirm|reject|cancel|fulfill|refund.request|refund.approve|reassign|export|note|policy.manage`.

---

## 11. Reports
Gross/net by parent and suborder; cancel/reject rates; reservation expiry rate; payment fail rate; fulfilment/delivery SLA; COD collection gaps.

---

## 12. Testing (mandatory)
- Multi-vendor confirm reserves all or none (transaction).
- Concurrent last-unit: one wins.
- TTL release then late webhook reconciliation paths.
- Reject one suborder: others proceed; allocation refunded.
- Coupon allocates only to eligible lines; funding → commission snapshot.
- Delivery fees per suborder sum to parent.
- COD per-suborder isolation.
- Tenant/vendor IDOR; idempotent confirm/pay.

---

## 13. Cross-module
Product, Inventory, Tax, Payment/Ledger, Delivery, Marketing, Notifications, Support, Analytics, CRM.

---

## 14. Deferred (not blocking this freeze)
- All-or-nothing checkout as non-default Tenant toggle (schema-ready).
- Gateway native split-settlement (adapter concern in Payment freeze).
- Weighed goods final adjustment (Inventory/Fulfilment workshop).
- Recurring order billing engine (later).

---

## Next workshop
**Payment & Ledger Management** — captures, allocations, commission posting, discount funding ledger, refunds, COD reconciliation, settlements; honor this Order freeze.
