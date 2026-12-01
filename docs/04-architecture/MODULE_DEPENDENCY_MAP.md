# Module dependency map

Identity & Access → Tenancy/SaaS entitlements → Platform configuration → Business Modules → Zones → Vendor/Store/Branch → Catalog/Products → Inventory → Cart/Checkout → Orders.

Module blueprints in `docs/12-module-blueprints/` define operational depth; this map only orders build dependencies.

Orders depend on Payments, Pricing/**multi-tax**, **multi-currency**, Inventory and Fulfillment. I18n/language packs cross-cut UI and notification templates. Delivery/Dispatch depends on Orders and Zones. Commissions, Disbursement and Settlements depend on completed/eligible order and payment events **and may read active subscription package overrides**. Vendor subscription billing depends on Store, Plans/Packages, Entitlements and Payment integration. Dual monetization: commission (Phase 11) + subscriptions (Phase 12) are both required. Marketing depends on Customer, Catalog and Checkout. Module context switcher scopes admin read models but is not a security boundary by itself—policies still enforce. Reporting consumes domain events/read models but must not become the source of truth.

Update this map when dependencies change. Avoid circular module dependencies.
