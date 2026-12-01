# Module: Zone Management

- Status: **frozen**
- Frozen date: 2026-11-04
- Depends on: Maps adapter, Tenancy, Modules, Tax/payment method hooks, Stores/Branches
- Enables: Discovery, delivery fees, checkout serviceability, dispatch

---

## Frozen decision summary

| Topic | Decision |
|-------|----------|
| Definition | Service areas via polygon and/or PIN/postal list and/or radius |
| Authority | Zones authoritative for delivery eligibility; store radius is hint only |
| Overlap | Allowed; checkout picks store/branch first then validates zone membership |
| Out of zone | **Hard fail** checkout for delivery mode (show unserviceable); browse may show “does not deliver to you” |
| Fees | Base fee config on zone + distance slabs; suborder fee engine (Order freeze) |
| Assignment | Stores/branches many-to-many with zones |
| Tax/payments | Zone may restrict payment methods and tax profile hints |

---

## 1. Overview
Where the marketplace can sell and deliver; customer location gate before catalogue/fulfilment promises.

---

## 2. Subfeatures
### 2.1 Create/edit
Name, description, status, geometry (GeoJSON), postal codes, radius center+km, delivery fee defaults, min order, max distance, ETA template, payment methods allowlist, tax profile link, supported modules, hours.

### 2.2 Store/branch assignment
Assign/unassign; enable delivery per assignment; PIN restrict optional.

### 2.3 Customer location
Detect/select → validate → eligible stores → stock/branch → ETAs (Order/Product rules).

### 2.4 Analytics
Orders/revenue per zone, success rate, avg time, cancel rate, heatmaps (phaseable).

---

## 3–14.
Actors: Tenant Admin CRUD; Vendor view coverage; Customer set location.  
Automations: cache invalidation on edit.  
DB: `zones`, `zone_geometries`, `zone_postal_codes`, `store_zone`, `branch_zone`.  
APIs: resolve serviceability; admin CRUD; fee estimate.  
UI: map editor, PIN import, assignments.  
Integrations: Google Maps / Mapbox.  
Tests: out-of-zone blocked; multi-zone store; fee snapshot.  
Deferred: dynamic surge pricing by zone demand.
