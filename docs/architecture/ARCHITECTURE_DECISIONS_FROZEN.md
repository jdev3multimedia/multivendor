# Vendora — Frozen foundational architecture decisions

- Status: **frozen** (product owner approved 2026-11-04)
- Nature: Initial **engineering planning targets and business-architecture defaults** — **not** measured capacity guarantees
- Legal caveat: Merchant-of-record and payment-collection structure must still be validated for launch jurisdiction, gateway, and marketplace regulations before go-live
- Next: **ERD + API approval** (Product, Order, Payment, Inventory core all frozen)

Any change requires a documented product decision.

---

## 1. Capacity planning baseline (planning targets only)

Design for ≥ **1,000 active stores** at launch baseline, with architecture that can scale toward **5,000+** without rewriting the application. Validate with load tests and realistic data skew.

| Metric | Launch | Growth | High scale |
|--------|--------|--------|------------|
| Active stores | 1,000 | 3,000 | 5,000+ |
| Concurrent customers | 2,000 | 10,000 | 25,000+ |
| Peak API requests/sec | 300 | 1,000 | 3,000+ |
| Peak orders/minute | 100 | 300 | 1,000+ |
| Product catalogue | 1 million | 3 million | 10 million+ |
| Peak search requests/sec | 100 | 400 | 1,000+ |

### Production SLOs (targets under agreed test workload)

| Service | Target |
|---------|--------|
| Public storefront availability | 99.9% |
| Critical checkout availability | 99.95% |
| Product listing API p95 | &lt; 500 ms |
| Product details API p95 | &lt; 400 ms |
| Cart API p95 | &lt; 500 ms |
| Checkout API p95 | &lt; 1 s excluding external gateway delays |
| Internal order processing | 99% within 5 s |
| Critical payment webhook processing | 99% within 30 s |

### Recovery targets

| Metric | Target |
|--------|--------|
| RPO – database | ≤ 5 minutes |
| RTO – critical commerce services | ≤ 60 minutes |
| RTO – noncritical reporting | ≤ 4 hours |
| Database backups | Automated, encrypted |
| Restore testing | Monthly |
| Disaster recovery exercise | Quarterly |

Requires suitable infra, PITR where available, and tested procedures.

---

## 2. Merchant of Record (default)

**Vendor is the seller** of goods; Vendora operates the marketplace and technology platform.

| Party | Responsibility |
|-------|----------------|
| Vendor | Product listing, selling price, fulfilment, applicable product obligations |
| Vendora | Marketplace checkout UX, payment **orchestration**, commission calculation, vendor payable balances, settlements via supported provider arrangements |

Platform collection/orchestration does **not** automatically make Vendora the legal seller. Confirm legal MoR + payment-collection structure per launch jurisdiction/gateway before production payments.

---

## 3. Inventory reservation timing

**Reserve at checkout confirmation** (not on add-to-cart).

1. Add to cart → no reservation  
2. Start checkout → validate current stock  
3. Confirm checkout → **atomic reservation** (MySQL transaction + concurrency-safe updates)  
4. Payment success → reservation commits to sold/decremented stock  
5. Payment fail/expire → release reservation  
6. Late payment success → reconciliation handles safely (idempotent)

Initial reservation expiry: **10 minutes**, configurable by Admin and payment method.  
**Never** use Redis as sole source of truth for inventory.

---

## 4. Customer identity

**Global authentication identity** with **tenant-scoped relationships**.

- One login may work across stores/tenants where the product experience permits.
- Addresses/preferences shared only per consent and policy.
- Tenant-specific profiles, loyalty, and purchase relationships remain scoped.
- Orders always retain correct tenant, vendor, branch ownership.
- Vendors never see another vendor’s customer data without authorization.

---

## 5. Multi-vendor orders and payment capture

**One parent checkout/order**, **separate vendor suborders**, **linked payment allocations**.

Example: Customer pays ₹2,000 once → Vendor A ₹800 / B ₹700 / C ₹500 as suborders.

Rules:
- Parent order for customer experience and payment orchestration.
- Suborders own fulfilment and cancellation lifecycles.
- Parent payment record + allocations to suborders.
- Prefer single customer payment when gateway + legal structure allow.
- Do **not** assume one gateway capture always splits into separate vendor captures.
- Separate vendor payable and commission ledger entries (honor discount funding snapshots).
- Partial refunds/cancellations at suborder or line-item level.
- Vendor settlement independent per settlement rules.
- Gateway-specific split/connected-account behavior lives in **payment adapters**, not the order domain.

---

## 6. Workshop sequence (updated)

1. ~~Architecture decision freeze~~ → **done (this document)**  
2. **Order Management freeze** (next)  
3. Payment and ledger freeze  
4. Inventory and fulfilment freeze  
5. Database and API design approval (ERD, indexes, contracts, sequences)

Do not start application coding of checkout/payments until Order + Payment/Ledger freezes are complete (foundation/CI may proceed after this architecture freeze if owner authorizes).
