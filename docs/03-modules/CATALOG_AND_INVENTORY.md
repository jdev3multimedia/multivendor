# Catalog and inventory

Canonical operational depth for catalog: **frozen** blueprint  
`docs/12-module-blueprints/02-product-management/PRODUCT_MANAGEMENT.md`.

## Catalog (summary of frozen rules)
- Central multi-industry catalogue; types ≠ categories ≠ industry modules.
- Launch types: Simple, Variable, Digital, Food, Service, Bundle/Combo (Subscription later).
- SKU unique per **vendor**; variants own SKUs; branches share SKU, separate stock/price.
- Categories/subcategories **Admin-managed**; vendors select only.
- Moderation: configurable Auto / Manual / First-time for vendors and products separately.
- Branch-specific pricing at launch; wholesale later (price-list-ready).
- Platform Admin discount campaigns with platform / vendor / shared funding → commission base.

## Inventory capabilities
Store/branch stock, warehouses, stock ledger, adjustments, transfers, reservations, low-stock alerts, purchase/restock workflows, optional batch/lot and expiry tracking (vertical capability).

## Invariants
- Inventory changes are immutable movements or ledger entries.
- Available stock derived consistently from on-hand, reserved, safety rules.
- Checkout reserves stock atomically per branch/SKU.
- Concurrent purchase tests prevent overselling.
- Returns/restocks need explicit disposition rules.
- Product visibility and stock availability must not be confused.
- Bundle/combo deductions follow frozen Product rules.
