# Module: Inventory & Fulfilment (operational freeze)

- Status: **frozen** (core reservation/fulfilment path)
- Frozen date: 2026-11-04
- Companion: `INVENTORY_MANAGEMENT.md` (broader warehouse/procurement remains draft depth)
- Depends on: Frozen Product (branch SKU), Order, Payment

---

## Frozen rules

| Topic | Decision |
|-------|----------|
| Stock truth | MySQL `inventory_items` + immutable `inventory_movements`; Redis never SoT |
| Scope | Per **branch + sellable SKU** (variant); vendor catalogue shared |
| Available | `on_hand - reserved - safety_stock` (safety default 0) |
| Add to cart | No reservation |
| Checkout start | Read available; fail lines if insufficient |
| Checkout confirm | Insert `stock_reservations` rows in same DB transaction as orders; decrement **available** via reserved qty; optimistic lock / conditional update |
| TTL | Default 10 minutes from confirm; job releases expired if still `pending` |
| Payment success | Reservation `committed` → movement `sale` reducing on_hand; reserved released |
| Pay fail/expire/cancel/reject | Reservation `released`; reserved qty returned |
| Late pay after release | Re-check stock; if OK new reserve+commit; else refund path (Payment freeze) |
| Bundle | Reserve/commit each component SKU per BOM snapshot on line |
| Digital / service | No physical stock movement (capability flag); still may use capacity slots later |
| Adjustments | Reason-coded movements only; permission gated |
| Transfers | Branch↔branch via transfer docs; not silent edits |
| Oversell | Impossible for committed path if conditional update `available >= qty` enforced |

## Weighed goods
**Deferred** to vertical capability workshop: estimate at order, final weight adjustment with customer consent + payment adjustment. Schema stub allowed (`estimated_weight`, `final_weight`) without full workflow freeze.

## Testing
Concurrent last-unit; TTL release; reject suborder releases only its lines; bundle components; tenant/branch isolation.

## Next
ERD + API contracts approval consolidating Product, Order, Payment, Inventory freezes.
