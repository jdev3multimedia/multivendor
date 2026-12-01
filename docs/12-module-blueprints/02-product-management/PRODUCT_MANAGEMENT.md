# Module: Product & Catalog Management

- Status: **frozen**
- Product name context: Vendora
- Frozen date: 2026-11-04
- Depends on: Identity/RBAC, Tenant context, Store/Vendor/Branch, Categories/Brands/Attributes (Admin-owned), Tax, Currency, I18n, Inventory hooks, Module/vertical capabilities, Subscription entitlements, Discount/commission funding rules (Finance)
- Enables: Cart/Checkout, Orders, Search, Promotions, Ads, Flash sales, Analytics, POS

Any change to frozen rules requires a documented product decision—not an informal code change.

---

## Frozen baseline decisions

| # | Decision | Selection |
|---|----------|-----------|
| 1 | SKU uniqueness | **Per vendor** (`UNIQUE(vendor_id, sku)`); variants have their own SKUs; branches share catalogue SKUs |
| 2 | Launch product types | **Simple, Variable, Digital, Food, Service, Bundle/Combo**; Subscription product type **later** |
| 3 | Moderation | **Admin configurable** separately for vendors and products: Automatic / Manual / First-time manual; restricted categories can force manual product approval |
| 4 | Pricing | **Branch-specific at launch**; wholesale/B2B **later**; price-list engine future-ready |
| 5 | Discount / commission | **Platform Admin controls** campaigns, funding allocation, commission treatment; funding = platform / vendor / shared |

### Additional frozen technical rules
1. One central product catalogue supporting multiple industries (not a separate product system per vertical).
2. **Categories and subcategories are created and managed only by Admin** (Tenant Admin / Super Admin as scoped); vendors only select Admin-created categories.
3. Product types, categories, and industry modules remain **independent** capabilities—never hardcode behaviour from category name alone.
4. Variations support individual SKUs and inventory.
5. Branches share the vendor catalogue but maintain **separate stock** and **branch-level pricing**.
6. Vendor approval and product approval are **independent** configurations.
7. All approval and discount settings enforced in **Laravel** (permissions + domain logic).
8. Financial calculations use balanced ledger with immutable entries; refunds reverse discount/commission correctly.
9. Wholesale and subscription product types are future-ready without blocking launch.
10. Multi-tenant security: always validate vendor belongs to active tenant when enforcing SKU uniqueness.

---

## 1. Module overview
Administrators and vendors create, organize, approve, price, tax-relate, promote, publish, and analyze products across their lifecycle for grocery, supermarket, pharmacy, electronics, fashion, general retail, and other industries via one flexible engine.

Actors:
- **Super Admin** — cross-tenant policy/templates where permitted; SaaS limits.
- **Tenant Admin** — categories, moderation policy, approvals, merchandising, marketplace catalog rules.
- **Vendor** — own catalogue within entitlements; select Admin categories only.
- **Customer** — published/available products via Storefront APIs; server-side prices only.

---

## 2. Subfeatures

### 2.1 Product creation & basic information
Name, slug/SEO URL, short & full description, SKU, barcode/QR, brand, Admin category/subcategory, product type, images, gallery, video, tags, country of origin, manufacturer, warranty, specifications, weight/dimensions, UOM, status.

- Auto-generate unique SKU **within vendor** when configured; authorized override allowed if still unique per vendor.
- Tax-inclusive/exclusive + multi-currency display rules.
- Multi-language content fields.

### 2.2 Product types
| Type | Launch | Behaviour |
|------|--------|-----------|
| Simple | Yes | One sellable SKU |
| Variable | Yes | Attribute matrix; each variant own SKU/price/stock/barcode |
| Digital | Yes | Electronic delivery; skip physical ship fields |
| Food | Yes | Add-ons, customisation, prep time, availability |
| Service | Yes | Duration, booking availability, service location |
| Bundle/Combo | Yes | Fixed and configurable combos; inventory deduction rules |
| Subscription | Later | Recurring purchase/delivery—do not block launch architecture |

Industry-specific needs (IMEI, expiry, weight pricing, etc.) are **capability flags / vertical modules**, not separate product engines.

### 2.3 Variants & attributes
Generate or manually create combinations. Per variant: SKU (unique per vendor), barcode, price, sale price, stock (Inventory), weight, images, availability, status.

### 2.4 Pricing management
**Launch:** regular price, sale price, purchase cost (permissioned), min/max selling price, **branch-specific prices**, scheduled price changes, bulk updates, tax-inclusive/exclusive display, currency-specific pricing.

**Later:** wholesale tiers, customer-group / B2B negotiated lists—design price-list tables now; do not expose wholesale UI at launch.

**Invariant:** Laravel calculates final payable price. Clients never submit trusted finals.

Branch model: shared vendor catalogue SKU; per-branch availability, selling price, inventory, promo eligibility, hours/fulfilment.

### 2.5 Approval & moderation
**Vendor approval** and **product approval** are separate Tenant/Admin settings:

| Mode | Vendor | Product |
|------|--------|---------|
| Automatic | Auto-approve registrations | Publishable without review |
| Manual | Every application reviewed | Every new product reviewed |
| First-time manual | First application manual; later may auto | First products from vendor manual; later may auto |

Also: approve/reject/suspend/reactivate; request documents (vendors); reapproval after significant product changes; **restricted categories always manual** for products regardless of global mode.

Approving a vendor never auto-approves their products.

### 2.6 Visibility & availability
Draft, Pending review, Approved, Published, Unpublished, Rejected, Archived, Out of stock, Scheduled, Temporarily unavailable—plus store hours, vendor status, zone, branch stock/price, location, restrictions, delivery/pickup, module + entitlements.

### 2.7 Bulk management
CSV/Excel import/export, bulk media/category/price/stock/status, validation, failed-row reports, history—**queued jobs**.

### 2.8 SEO & merchandising
Meta, canonical, slug, structured data, related/FBT/featured/best-sellers/new/trending, badges, sorting.

### 2.9 Product analytics
Views, clicks, ATC, conversion, units, revenue, returns, refunds, turnover, variant performance—**gross vs net vs refunds vs cancelled** distinguished.

### 2.10 Tax, discounts & commission linkage
- Product/category tax class (multi-tax).
- Platform Admin owns discount campaigns and **funding source**: platform-funded / vendor-funded / shared.
- Commissionable amount follows funding rules (see §2.11); snapshot on order.
- Category/product commission overrides when finance allows.

### 2.11 Discount funding → commission (frozen examples)
Assume 10% commission for illustration:

**Platform-funded:** list ₹1000, discount ₹100, customer pays ₹900 → commissionable ₹1000 → commission ₹100 → vendor ₹900; platform bears ₹100.

**Vendor-funded:** commissionable ₹900 → commission ₹90 → vendor ₹810.

**Shared (platform ₹60 / vendor ₹40):** commissionable ₹960 → commission ₹96 → vendor ₹864.

Required: store funding breakdown; ledger every discount; vendor sees breakdown; refunds reverse discount + commission correctly; platform-funded discounts must not reduce vendor earnings below the funding policy.

---

## 3. Actor functionality

### Super Admin
SaaS catalog limits; optional global attribute templates; audited cross-tenant tools.

### Tenant Admin
Own all categories/subcategories/brands/attributes/units; configure vendor + product approval modes; moderation queues; enable product types; merchandising; discount campaigns + funding; reports.

### Vendor
CRUD own products/variants; select Admin categories; branch prices/availability; submit for approval; bulk import; own analytics. No independent platform-promotion funding control.

### Customer
Only published & serviceable products for zone/module/branch resolution. No cost price.

---

## 4. Automations
SKU generation (vendor-scoped); slug uniqueness; import/export jobs; scheduled publish/price; re-moderation triggers; search index sync; OOS visibility; notifications on approval/rejection/import.

---

## 5. Database (candidate)
`products` (tenant_id, vendor_id, type, …), `product_variants` (**unique (vendor_id, sku)** at product or variant grain—enforce on sellable SKU rows), `product_branch_prices`, `product_branch_availability`, inventory tables per branch/SKU, `categories` (admin-managed), translations, media, attributes, tax classes, `product_approvals` / events, import jobs, SEO, relations, badges, analytics rollups, discount funding snapshots on order lines (Finance-owned but catalog-aware).

Barcode validation separate from SKU uniqueness; same barcode may represent the same trade item when legitimate.

---

## 6. APIs
Vendor: CRUD, variants, branch price/availability, media, submit approval, import status, analytics.  
Tenant Admin: categories, moderation, settings, discounts funding.  
Customer: list/search/detail with resolved branch price.  
Webhooks: `product.created|updated|approved|rejected|published` (tenant-scoped).

---

## 7. UI pages (Shopify-pattern)
Product list/tabs; create/edit; variant matrix; branch pricing panel; approval queues (vendor + product); bulk import; category/attribute/brand/unit admin; analytics; discount campaign admin (Finance/Marketing UI may own shell).

---

## 8. Validation & business rules
- Required fields by product type.
- **SKU unique per vendor**; variant SKUs unique within that vendor.
- Vendor must belong to active tenant.
- Vendors cannot create categories.
- Sale ≤ regular unless override permission.
- Publish blocked without required approval state.
- Restricted category → always manual product approval.
- Digital/Food/Service/Bundle field requirements by type.
- Branch price currency must be an enabled currency.

---

## 9. Integrations
Object storage; Meilisearch; optional barcode tools.

---

## 10. Permissions (examples)
`catalog.categories.manage`, `catalog.products.*`, `catalog.products.approve`, `catalog.prices.manage`, `catalog.prices.branch`, `catalog.cost.view`, `catalog.analytics.view`, `vendors.approve`, `marketing.discounts.manage`, `marketing.discounts.funding.set`.

---

## 11. Reports
Product performance; approval SLA; import rates; branch price gaps; discount funding vs commission impact (with Finance).

---

## 12. Testing
- Two vendors same SKU allowed; same vendor duplicate SKU rejected.
- Branch A/B different prices resolve correctly for customer location/branch.
- Moderation modes + restricted category override.
- Vendor approve ≠ product approve.
- Platform vs vendor vs shared discount → commission math + refund reversal.
- Customer API never leaks drafts/cost.
- Bundle inventory deduction; food add-ons schema; digital skips shipping.
- Tenant isolation on all catalog writes.

---

## 13. Cross-module interactions
| Module | Interaction |
|--------|-------------|
| Inventory | Per-branch stock on shared SKU |
| Tax | Tax class on checkout lines |
| Finance / Commission | Funding-aware commissionable base |
| Marketing / Coupons / Flash | Campaigns under Admin control + funding |
| Cart/Orders | Snapshot SKU, branch price, tax, discount funding |
| Search | Index publishable products |
| Notifications | Approval/import events |
| Entitlements | Max products/types |
| Zones/Stores/Branches | Availability + price resolution |
| Vendor onboarding | Separate approval setting |

---

## 14. Remaining open (do not unblock Product freeze)
Deferred to later workshops—not Product baseline blockers:
- Exact restricted-category list per tenant vertical
- Wholesale price-list schema detail (design stub only)
- Subscription product billing (later type)
- Full discount campaign UI ownership (Marketing vs Finance shell)

---

## Next workshop
**Order Management** — multi-vendor checkout, state machines, payment/tax/delivery/coupon/partial refund interaction with these pricing and funding rules.
