# Database schema design guide

Create an ERD and data dictionary before implementation. Include table purpose, columns, types, nullability, indexes, foreign keys, tenant ownership, retention and PII classification.

## Candidate domains/tables
Identity: users, roles, permissions, model_has_roles, model_has_permissions, sessions.
Tenancy: tenants, tenant_domains, tenant_settings, tenant_memberships, tenant_entitlements, usage_records.
Commerce: vendors, stores, store_branches, customers, addresses, categories, products, product_variants, attributes, media.
Inventory: warehouses, inventory_items, inventory_movements, stock_reservations, purchase_orders, stock_transfers.
Orders: carts, cart_items, checkouts, orders, order_items, order_status_history, shipments, returns, refunds.
Finance: payment_attempts, payments, payment_webhook_events, ledger_accounts, ledger_entries, commissions, payout_requests, payout_batches, settlements, currencies, exchange_rates, tax_rates, tax_rules, order_tax_lines.
SaaS: plans, plan_features, subscriptions, subscription_items, invoices, invoice_lines, subscription_events.
Delivery: delivery_agents, delivery_assignments, delivery_locations, delivery_zones.
Growth/support: coupons, promotions, loyalty_accounts, loyalty_transactions, referrals, reviews, support_tickets, notifications.
i18n: languages, translations (or equivalent), localized content keys for catalog/CMS/templates.
Platform: audit_logs, webhook_endpoints, webhook_deliveries, idempotency_keys, outbox_events, feature_flags.

These are candidate entities, not a final schema. Normalize after workflows and cardinalities are confirmed. Use MySQL InnoDB, foreign keys where appropriate, explicit tenant ownership, composite indexes, and migrations. Avoid storing derived totals without a reconciliation strategy.
