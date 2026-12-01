# Docs-first policy (approved)

**Do not prioritize application code** until the important management modules have **detailed, frozen operational scope** (same depth as Product and Order Management).

## Already frozen (commerce core)
- Architecture decisions
- Product & Catalog
- Order Management
- Payment & Ledger
- Inventory reservation / fulfilment core

## Must deepen / freeze before coding feature work
1. Store Management  
2. Vendor Management  
3. Subscription Management (SaaS + vendor packages)  
4. Zone Management  
5. Module Management  
6. Delivery Management  
7. Reports & Analytics  
8. Settings Management  
9. Third-party APIs & Integrations  
10. Advertisement Management  
11. Coupon & Promotion Management  
12. Flash Sale Management  
13. User Management  
14. Notification & Reminder Management  

Also important — **frozen:** Returns/Disputes, Support, CMS, Search, CRM, Abandoned Cart, Referral/Loyalty, Reviews, White-Label, Wallet, Audit, Security, Marketing Control Center, POS, Procurement, Import/Export, API & Webhooks, Backup & System Health, Tax & Invoice.

The management workshops listed in the product blueprint are frozen. The owner authorized the first code slice: Laravel foundation with host-based tenant resolution (`apps/backend`). Do not implement further modules until the owner names the next slice.

## Scaffolding note
Any Laravel/Next skeleton under `apps/` is optional scaffolding only. It is **not** permission to implement unfrozen modules. Agents must expand blueprints under `docs/12-module-blueprints/` first.

## Agent rule
When the owner says to continue: prefer **freezing the next management doc** over generating features/code, unless they explicitly authorize implementation of an already-frozen vertical slice.
