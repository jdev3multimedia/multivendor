# Module: Settings Management

- Status: **frozen**
- Frozen date: 2026-11-04
- Depends on: Tenancy, Security, Tax, Currency, I18n, Modules
- Companion: `INTEGRATIONS_MANAGEMENT.md`

---

## Frozen decision summary

| Topic | Decision |
|-------|----------|
| Scopes | **Platform** / **Tenant** / **Vendor** / **Store-Branch** — four levels |
| Locking | Platform can mark keys non-overridable by tenants |
| Money history | Changing default currency **never** rewrites historical orders |
| Approval policies | Vendor + product moderation modes live in Business settings |
| Maintenance | Platform and Tenant maintenance mode supported |
| Legal pages | Managed here and/or CMS; required links before go-live |

---

## 1. Overview
Central configuration hub with strict scope separation (reference Business Settings + System Management IA).

---

## 2. Subfeatures

### 2.1 General
Name, logo, favicon, description, contacts, support, timezone, language, currency, date/time formats, maintenance, country, address format.

### 2.2 Business
Verticals enabled, vendor registration open, vendor/product approval modes, order acceptance rules, min/max order, delivery/pickup defaults, customer registration requirements, all-or-nothing checkout toggle (default off).

### 2.3 Currency
Multi-currency enablement, defaults, symbols, precision, FX rates source, auto-update flag.

### 2.4 Language & localization
Languages, default, RTL, translation entry points, template locales.

### 2.5 Tax & GST
Rates/categories hooks into Tax module; GSTIN; inclusive/exclusive display default.

### 2.6 Store operating defaults
Inherited hours/capacity patterns (overridable per store/branch).

### 2.7 Legal & policy
Terms, privacy, refund, cancellation, vendor agreement, delivery agreement, cookies, shipping, subscription agreement, consents.

### 2.8 Security
Password policy, MFA for privileged roles (required for Super Admin), session TTL, login attempt limits, upload allowlists, API rate defaults, retention, security notifications.

### 2.9 Business Settings tabs (reference IA mapping)
Business Info, Payment (pointers to Finance), Vendor, Order, Refund, Deliveryman, Customer, Priority Setup, Disbursement, Automated Message — each maps to structured settings keys + deep links to owning modules.

---

## 3–14.
Actors edit only their scope. DB: `settings` scoped rows or JSON with schema validation + audit.  
APIs: get/patch by scope. UI: settings nav groups.  
Tests: tenant cannot override locked keys; currency change leaves history intact.  
Deferred: per-branch override of every key (only ops-relevant keys).
