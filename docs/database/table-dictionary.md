# Table dictionary — commerce core (stub)

Expand during ERD approval. Priority tables:

| Table | Purpose |
|-------|---------|
| tenants, tenant_domains | Marketplace tenancy |
| vendors, stores, branches | Seller structure |
| categories, products, product_variants | Catalogue (Admin categories) |
| product_branch_prices, inventory_items, inventory_movements, stock_reservations | Price/stock |
| orders (parent), order_suborders, order_items, tax/discount allocation tables | Orders |
| payments, payment_allocations, payment_webhook_events | Money in |
| ledger_accounts, ledger_entries, commissions, payout_requests | Money out |
| delivery_agents, delivery_assignments | Fulfilment riders |

Full columns/indexes: produce with migration plan in Phase 02.
