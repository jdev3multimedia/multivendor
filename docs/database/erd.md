# ERD — commerce core

Status: **approved** (2026-11-04) — proceed to migrations in Phase 02/foundation.  
Authoritative rules: Product, Order, Payment, Inventory freezes.

## Core entities (Mermaid)

```mermaid
erDiagram
  TENANTS ||--o{ VENDORS : has
  VENDORS ||--o{ STORES : owns
  STORES ||--o{ BRANCHES : has
  VENDORS ||--o{ PRODUCTS : catalogues
  PRODUCTS ||--o{ PRODUCT_VARIANTS : variants
  BRANCHES ||--o{ INVENTORY_ITEMS : stocks
  PRODUCT_VARIANTS ||--o{ INVENTORY_ITEMS : sku
  BRANCHES ||--o{ PRODUCT_BRANCH_PRICES : prices

  CUSTOMERS ||--o{ ORDERS_PARENT : places
  TENANTS ||--o{ ORDERS_PARENT : scopes
  ORDERS_PARENT ||--|{ ORDER_SUBORDERS : splits
  VENDORS ||--o{ ORDER_SUBORDERS : fulfils
  BRANCHES ||--o{ ORDER_SUBORDERS : from
  ORDER_SUBORDERS ||--|{ ORDER_ITEMS : lines
  ORDER_ITEMS ||--o{ ORDER_ITEM_TAX_LINES : taxes
  ORDER_ITEMS ||--o{ ORDER_DISCOUNT_ALLOCATIONS : discounts
  ORDER_ITEMS ||--o{ STOCK_RESERVATIONS : reserves

  ORDERS_PARENT ||--o| PAYMENTS : pays
  PAYMENTS ||--|{ PAYMENT_ALLOCATIONS : allocates
  ORDER_SUBORDERS ||--o| PAYMENT_ALLOCATIONS : to
  PAYMENT_ALLOCATIONS ||--o{ COMMISSIONS : yields
  LEDGER_ACCOUNTS ||--|{ LEDGER_ENTRIES : posts
```

## Critical constraints
- `UNIQUE(vendor_id, sku)` on sellable SKU rows  
- `UNIQUE(provider, provider_event_id)` on webhooks  
- Money: decimal + `currency_code`  
- Reservations: unique active reservation per checkout line  

## Next
Expand `table-dictionary.md` column-level; generate OpenAPI stubs under `openapi/`.
