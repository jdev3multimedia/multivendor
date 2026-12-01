# Page inventory

Maintain a route-by-route inventory with role, purpose, states, API dependencies, permissions, and acceptance tests.

Canonical Platform panel IA (screenshot-backed): `docs/02-ux/PLATFORM_PANEL_NAVIGATION.md`.  
Admin look & component placement (Shopify-inspired): `docs/02-ux/ADMIN_UI_PATTERNS.md`.

## UI surfaces (approved)
Exactly **2 panels + 1 storefront**. There is no separate tenant admin panel; super admin performs tenant/marketplace admin work inside the Platform panel.

## Platform panel (Laravel)

### Global chrome
- Top nav: Users; Transactions & Reports; Settings shortcuts; Dispatch Management; search; language; notifications; **Modules context switcher**
- Sidebar menu search; user profile

### Dashboard (module-scoped)
- KPI cards, order workflow chips, gross sale chart, user statistics, ranking widgets (stores, items, deliverymen, customers)

### POS
- New Sale

### Order management
- Orders by status: All, Scheduled, Pending, Accepted, Processing, Order On The Way, Delivered, Canceled, Payment Failed, Refunded, Offline Payments
- Order Refunds → Refund Requests
- Flash Sales

### Promotion management
- Campaigns, Banners, Other Banners, Coupons, Push Notification, Advertisement

### Product management
- Categories → Category, Sub Category, Bulk Import, Bulk Export
- Attributes; Units
- Product Setup → Add New, Product Options, List, Low Stock List, Product Gallery, Review, Bulk Import, Bulk Export

### Store management
- New Stores, Add Store, Store List, Recommended Store, Bulk Import, Bulk Export

### Business management
- Zone Setup
- Module Setup → Add Business Module, Modules (list/status/edit)
- Business Settings tabs → Business Info (incl. maintenance mode, branding, map), Payment, Vendor, Order, Refund, Deliveryman, Customer, Priority Setup, Disbursement, Automated Message
- System Tax → Create Taxes, Setup Taxes
- Subscription Management → Subscription Package, Subscriber List, Settings
- Pages & Social Media; Gallery

### System management
- 3rd Party & Configurations → 3rd Party, Firebase Notification, Payment Setup, Analytics Script, AI Setup
- Language Setup; Login Setup; Email Template; Page Meta Data; App Settings; Websocket
- Addon Activation; Notification Channels; Clean Database; System Addons

## Vendor panel (Laravel)
- Vendor dashboard, onboarding, store profile, branches, staff
- Products / variants / options, inventory / low stock, media
- Orders and refunds (vendor-scoped)
- Promotions (vendor-scoped where entitled)
- Earnings, payouts / disbursement views, reports, settings

## Storefront (Next.js)
- Home, category listing, search results, store listing/detail, product detail, cart, checkout, payment result, order tracking, customer profile, addresses, order history, wishlist, reviews, support, legal/content pages.

## Shared states
Every data page must specify loading, empty, error, unauthorized, offline/retry, success, and pagination states as applicable.
