# Module: Search Management

- Status: **frozen**
- Frozen date: 2026-11-05
- Depends on: Catalog, Stores, Zones (serviceability), Integrations search adapter
- Source of truth: **Laravel/MySQL**. Search index is a rebuildable projection.

---

## Frozen decision summary

| Topic | Decision |
|-------|----------|
| Engine | **MySQL full-text at launch**; Meilisearch when catalogue/search load requires it (same query contract) |
| Scope | Tenant-scoped index or mandatory `tenant_id` filter — never cross-tenant hits |
| Documents | Products (published only), categories, stores (approved + open), brands |
| Location | Results filtered by customer zone/serviceability **after** or **inside** query; unavailable stores/products excluded |
| Launch features | Query, filters (category, price, store, module), sort (relevance, price, newest), autocomplete from product/store names |
| Later | Typo tolerance (Meilisearch), synonym admin UI, promote/pin, zero-result analytics dashboard, trending |
| Indexing | Async job on product/store publish/update/unpublish; full reindex command per tenant |
| Fallback | If search engine down, degrade to MySQL `LIKE`/full-text on primary DB with tighter limits |

---

## 1. Overview
Customer discovery across the tenant marketplace. Admin controls what is searchable by publication rules, not by a separate shadow catalog.

---

## 2. Subfeatures
Customer search + autocomplete; admin reindex; exclude unpublished/rejected/suspended; module filter; basic analytics counters (query, zero-result) stored for later UI.

---

## 3. Actors
Customer: search API.  
Tenant Admin: trigger reindex, view basic zero-result list (simple table at launch).  
Vendor: no global search config.  
Super Admin: platform reindex tools.

---

## 4–8.
Events: `product.published`, `product.updated`, `store.suspended` → index jobs (queue `search-indexing`, not payments).  
API: `GET /customer/search?q=&module=&zone=`.  
Rules: pagination required; max page size; no cost price in payload.

---

## 9–14.
Adapter interface `SearchIndex`.  
Tests: tenant isolation; draft product absent; suspended store absent; reindex idempotent.  
Deferred: synonym CRUD UI, learning-to-rank, personalized ranking.
