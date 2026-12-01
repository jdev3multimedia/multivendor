# Ecosystem connections & Super Admin navigation

## How modules connect (purchase lifecycle)
1. Customer visits storefront → Store + Zone + Product  
2. Search/select → Search + Catalog + Pricing + Inventory  
3. Discount → Coupons / Flash / Marketing (+ funding rules)  
4. Checkout → Cart + Tax + Delivery fees + Payment  
5. Order created → Orders + Inventory reservation + Vendor  
6. Vendor notified → Notifications  
7. Delivery assigned → Zones + Delivery + Maps  
8. Delivered → Tracking + Notifications + Orders  
9. Settlement → Commission + Ledger + Payouts (funding-aware)  
10. Reports updated → Analytics read models  
11. Review request → Notifications + Reviews + CRM  

One connected transaction lifecycle—modules must not be built as isolated CRUDs.

## Recommended third-party stack
| Area | Suggested service |
|------|-------------------|
| Indian payments | Razorpay |
| International payments | Stripe |
| WhatsApp | Meta WhatsApp Cloud API |
| SMS | MSG91 / Twilio |
| Email | Amazon SES |
| Maps | Google Maps / Mapbox |
| Search | Meilisearch |
| Images | Cloudinary (optional) |
| Files | S3 / Cloudflare R2 |
| Push | Firebase Cloud Messaging |
| Analytics | GA4 |
| Errors | Sentry |
| CDN/security | Cloudflare |
| Queues/cache | Redis |
| Realtime | Laravel Reverb |
| API docs | OpenAPI |

Adapters only—never hard-code into domain services.

## Planned sidebar

Canonical tree: `docs/02-ux/PLATFORM_PANEL_NAVIGATION.md`. Ten groups:

1. **Product Management** — Categories, product types, variants, attributes, industry-specific fields, approval, bulk imports.
2. **Order Management** — Parent orders, vendor suborders, status flows, cancellation, fulfilment, refunds.
3. **Store & Vendor Management** — Business registration, branches, staff, verification, store configuration.
4. **Inventory Management** — Branch stock, reservations, batches, expiry, serial numbers, stock transfers.
5. **Payment & Financial Management** — Gateway configuration, commissions, discount funding, ledger, settlements, refunds.
6. **SaaS, Subscription & Module Management** — Plans, feature entitlements, usage limits, billing, module dependencies.
7. **Zone & Delivery Management** — Maps, serviceability, delivery fees, dispatch, tracking.
8. **Marketing & Customer Management** — Advertisements, coupons, flash sales, CRM, loyalty, referrals.
9. **Users, Notifications & Integrations** — Permissions, automated reminders, communication providers, external APIs.
10. **Reports, Settings & System Operations** — Analytics, configurations, monitoring, audit, security, backup, recovery.

Tenant Admin sees the same groups inside one marketplace. Vendor sees store-scoped product, inventory, suborders, staff, and earnings. Shopify-inspired chrome. Dashboard sits above these groups.
