# Module: Inventory Management

- Status: **draft** (detailed blueprint)
- Depends on: Product (frozen SKU/branch model), Stores/Branches, Warehouses, Orders, Procurement (optional)
- Enables: Checkout reservation, OOS visibility, POS, Reports

## 1. Module overview
Tracks on-hand, reserved, and available stock per sellable SKU at branch/warehouse. Prevents overselling; supports grocery/retail advanced flows without forcing every tenant to use procurement.

## 2. Subfeatures
- Stock per branch/SKU (shared catalogue SKU, separate qty—frozen Product rule).
- Warehouses; stock ledger (immutable movements).
- Adjustments, transfers between branches/warehouses.
- Reservations at checkout; release on cancel/expire.
- Low-stock alerts; safety stock.
- Optional batch/lot, expiry (vertical capability—pharmacy/grocery).
- Purchase orders / goods received (see Procurement module).
- Stock valuation reports.
- Flash-sale campaign stock coordination.
- Bundle component deduction rules.

## 3. Actor functionality
### Super Admin — policy defaults.
### Tenant Admin — warehouse config, cross-vendor stock audits if permitted.
### Vendor — adjustments, transfers, low-stock, import stock.
### Customer — sees availability only, never raw ledger.

## 4. Automations
Reserve/release jobs; low-stock notifications; expiry warnings; search availability reindex.

## 5. Database
`warehouses`, `inventory_items`, `inventory_movements`, `stock_reservations`, `stock_transfers`, `stock_adjustments`, optional `lots`/`batches`.

## 6. APIs
Vendor inventory adjust/list; Admin reports; internal reservation service used by Checkout (not public mutate).

## 7. UI pages
Stock list, low stock, adjust modal, transfer wizard, movement history, warehouse setup.

## 8. Validation
Non-negative available; concurrent conditional updates/row locks; adjustment reason required; tenant/vendor scope.

## 9. Integrations
Import/export; optional WMS; barcode scanners (POS).

## 10. Permissions
`inventory.view|adjust|transfer|warehouse.manage|export`.

## 11. Reports
On-hand, low/OOS, movement, valuation, fast/slow movers, expiring, warehouse compare.

## 12. Testing
Concurrent checkout cannot oversell; reservation expiry; bundle multi-SKU deduct; branch isolation.

## 13. Cross-module
Product, Orders, Flash Sale, POS, Procurement, Notifications, Reports.

## 14. Open decisions
Negative stock allowlist?; multi-warehouse routing algorithm for launch.
