# Platform panel navigation (reference-backed)

Source: Ferdill Cart / 6amMart-style admin UI screenshots (portal admin; Software Version noted as 3.7).  
System type: **multi-module multi-vendor on-demand marketplace** (Platform → Business Module → Zone → Store).  
Surface rule: this is the **only** admin UI for platform + marketplace ops. Vendor panel is separate.

The **planned sidebar** below is the information architecture to build. The Ferdill/6amMart tree later in this file stays as a reference checklist so those screens are not dropped.

## Planned sidebar

Same ten groups for Super Admin and Tenant Admin. Tenant Admin sees only their marketplace. Vendor panel uses the store-scoped subset called out under each group. Shopify-style chrome: light sidebar, search, status pills, header actions.

### Product Management
Blueprint: `docs/12-module-blueprints/02-product-management/PRODUCT_MANAGEMENT.md`

- Categories and subcategories (Admin only)
- Product types
- Products, variants, and attributes
- Industry-specific fields (shown when the business module needs them)
- Approval queue
- Bulk import and export

Vendor: own products, variants, and bulk import. Categories stay with Admin.

### Order Management
Blueprint: `docs/12-module-blueprints/03-order-management/ORDER_MANAGEMENT.md`

- Parent orders
- Vendor suborders
- Status flows
- Cancellation
- Fulfilment
- Refunds (with Returns)

Vendor: own suborders, accept/reject, fulfilment. Customer sees their parent order.

### Store & Vendor Management
Blueprints: `04-store-vendor/STORE_MANAGEMENT.md`, `VENDOR_MANAGEMENT.md`

- Business registration and applications
- Stores and branches
- Staff
- Verification / KYC
- Store configuration

Vendor: own store, branches, and staff.

### Inventory Management
Blueprint: `docs/12-module-blueprints/09-inventory/INVENTORY_AND_FULFILMENT.md`

- Branch stock
- Reservations
- Batches and expiry (when the vertical capability is on)
- Serial numbers (when the vertical capability is on)
- Stock transfers

Vendor: stock for their branches. Procurement purchase orders stay under the optional Procurement module, not this group.

### Payment & Financial Management
Blueprints: `11-payment-finance/PAYMENT_AND_FINANCE.md`, `WALLET_MANAGEMENT.md`

- Gateway configuration
- Commissions
- Discount funding
- Ledger
- Settlements and payouts
- Refunds

Vendor: own earnings and payout status. They do not change gateway keys or commission rules.

### SaaS, Subscription & Module Management
Blueprints: `06-subscriptions/SUBSCRIPTION_MANAGEMENT.md`, `08-modules/MODULE_MANAGEMENT.md`

- SaaS plans and tenant billing (Super Admin)
- Vendor subscription packages (Tenant Admin)
- Feature entitlements and usage limits
- Module list and dependencies

Vendor: own subscription status only.

### Zone & Delivery Management
Blueprints: `07-zones/ZONE_MANAGEMENT.md`, `10-delivery/DELIVERY_MANAGEMENT.md`

- Maps
- Zones and serviceability
- Delivery fees
- Dispatch
- Tracking

Vendor: own riders and assignments when store-configured delivery is on.

### Marketing & Customer Management
Blueprints: advertisements, coupons, flash sales, marketing control center, CRM, reviews, referral and loyalty, abandoned cart, support.

- Advertisements
- Coupons
- Flash sales
- Campaigns
- CRM and segments
- Loyalty and referrals
- Reviews
- Abandoned carts
- Support tickets

Vendor: nominate campaigns and see reviews on their products. They do not create tenant-wide coupons.

### Users, Notifications & Integrations
Blueprints: `17-users/USER_MANAGEMENT.md`, `18-notifications/NOTIFICATION_MANAGEMENT.md`, `20-settings-integrations/INTEGRATIONS_MANAGEMENT.md`, `35-api-webhooks/API_AND_DEVELOPER_PORTAL.md`

- Users, roles, and permissions
- Automated reminders and templates
- Communication providers (email, SMS, WhatsApp, push)
- External APIs, webhooks, and API keys

### Reports, Settings & System Operations
Blueprints: reports, settings, CMS, white-label, audit, security, backup, `29-tax-invoice/TAX_AND_INVOICE_MANAGEMENT.md`.

- Analytics and fixed reports
- Business, currency, language, and tax configuration
- Content and legal pages
- Monitoring and system health
- Audit logs
- Security reviews
- Backup and recovery (Super Admin, second approver on production restore)

---

## Reference tree (Ferdill / 6amMart screenshots)

Use this tree to check that reference screens still have a home in the planned sidebar. It is not a second navigation to build.

## Global chrome

### Top navigation
- Users
- Transactions & Reports
- Settings (quick links)
  - System Module Setup
  - Zone Setup
  - Business Settings
  - 3rd Party
  - Social Media and Page Setup
  - View All
- Dispatch Management
- Global search
- Language selector
- Notifications
- **Modules context switcher** (active business module / vertical context), e.g. Supermarket, Beauty & Cosmetics, Electronics & Home, Package Courier Delivery Services, Ready to Eat, Bakery, Hardware, The Market; plus add-module affordance

### Sidebar search
- Search Menu

---

## Module-scoped operations (when a business module is selected)

These sections appear in marketplace/ops context (example: Supermarket).

### Dashboard
- Overview KPIs: items, orders, stores, customers
- Order workflow status chips: Unassigned, Accepted by delivery man, Packaging, Out for delivery, Delivered, Canceled, Refunded, Payment failed
- Gross sale chart
- User statistics (customers / stores / delivery men)
- Rankings: top selling stores, most popular stores, top selling items, most rated items, top deliveryman, top customers

### POS section
- New Sale

### Order management
- Orders
  - All
  - Scheduled
  - Pending
  - Accepted
  - Processing
  - Order On The Way
  - Delivered
  - Canceled
  - Payment Failed
  - Refunded
  - Offline Payments
- Order Refunds
  - Refund Requests
- Flash Sales

### Promotion management
- Campaigns
- Banners
- Other Banners
- Coupons
- Push Notification
- Advertisement

### Product management
- Categories
  - Category
  - Sub Category
  - Bulk Import
  - Bulk Export
- Attributes
- Units
- Product Setup
  - Add New
  - Product Options
  - List
  - Low Stock List
  - Product Gallery
  - Review
  - Bulk Import
  - Bulk Export

### Store management
- New Stores
- Add Store
- Store List
- Recommended Store
- Bulk Import
- Bulk Export

---

## Business management (platform configuration)

- Zone Setup
- Module Setup
  - Add Business Module
  - Modules (Business Module List: module id, name, type, total vendors, status toggle, edit)
  - Example module types from reference: Ecommerce, Food, Parcel, Electronics & Home, Household, Beauty & Cosmetics, Pharmacy & Wellness, Supermarket / Grocery, Demo
- Business Settings
  - Business Info (maintenance mode, business name, email, phone, country, address, map/lat-long, logo, favicon)
  - Payment
  - Vendor
  - Order
  - Refund
  - Deliveryman
  - Customer
  - Priority Setup
  - Disbursement
  - Automated Message
- System Tax
  - Create Taxes
  - Setup Taxes
- Subscription Management
  - Subscription Package
  - Subscriber List
  - Settings
- Pages & Social Media
- Gallery

---

## System management

- 3rd Party & Configurations
  - 3rd Party
  - Firebase Notification
  - Payment Setup
  - Analytics Script
  - AI Setup
- Language Setup
- Login Setup
- Email Template
- Page Meta Data
- App Settings
- Websocket
- Addon Activation
- Notification Channels
- Clean Database
- System Addons

---

## Coverage checklist vs product plan

| Nav area | Primary phase(s) | Notes |
|----------|------------------|-------|
| Dashboard / KPIs / rankings | 04, 18 | Reporting read models; not source of truth |
| Users | 03, 04 | Platform staff + customers + roles |
| Transactions & Reports | 11, 18 | Ledger, settlements, reports |
| Dispatch Management | 13 | Delivery assignment/ops |
| Modules switcher + Module Setup | 05, 16 | Business modules / verticals capability model |
| Zone Setup | 13 | Delivery/service zones |
| Business Settings tabs | 04, 05, 10, 11, 13 | Config schemas; server-enforced |
| System Tax | 10, 11 | Multi-tax rules; launch regime (e.g. India GST) still open |
| Subscription Management | 12 | Plans/subscribers/settings |
| Pages, Social, Gallery, Meta | 09, 15, 18 | CMS/content/SEO/media |
| POS New Sale | 16 | Advanced commerce / POS |
| Orders + status filters + refunds + offline payments | 10, 11 | Explicit order/payment state machines |
| Flash Sales + promotions set | 14 | Marketing |
| Categories / attributes / units / product setup | 07, 08, 15 | Catalog, inventory, reviews |
| Store management | 06 | Vendors/stores |
| 3rd party, language, login, email, app, websocket, addons, notifications, clean DB | 03, 17, 18, 20 | Integrations, i18n, ops tooling |

Items not yet fully specified in earlier high-level docs (now required in inventory): POS, Flash Sales, Offline Payments, Priority Setup, Disbursement, Automated Message, Recommended Store, Product Options, Other Banners, Advertisement, Clean Database, Addon Activation, System Addons, Websocket settings, Page Meta Data, Login Setup, Modules context switcher.
