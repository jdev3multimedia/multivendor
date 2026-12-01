# Vendora System Design Assessment

Status: **foundational architecture frozen** (2026-11-04) — see `ARCHITECTURE_DECISIONS_FROZEN.md`.  
Application commerce code still waits on Order → Payment/Ledger freezes.  
Source binding prompt: `docs/00-start-here/PRODUCTION_SYSTEM_DESIGN_MASTER_PROMPT.md`

Legend: **FACT**, **FROZEN**, **ASSUMPTION** (must still be load-tested), **OPEN**.

---

## 1. Repository audit (FACT)
Documentation-first repo; no Laravel/Next apps yet. Product Management frozen; Order Management next. Master production prompt filed.

---

## 2. Architecture shape (FROZEN direction)
Modular Laravel monolith + Next.js storefront + apps; shared MySQL + tenant scopes; Redis cache/queues (not money/stock SoT); search as rebuildable projection; S3-compatible media; ops console + observability per master prompt.

---

## 3. Workload & SLOs (FROZEN planning targets — not measured capacity)

| Metric | Launch | Growth | High scale |
|--------|--------|--------|------------|
| Active stores | 1,000 | 3,000 | 5,000+ |
| Concurrent customers | 2,000 | 10,000 | 25,000+ |
| Peak API req/s | 300 | 1,000 | 3,000+ |
| Peak orders/min | 100 | 300 | 1,000+ |
| Catalogue | 1M | 3M | 10M+ |
| Peak search req/s | 100 | 400 | 1,000+ |

SLOs: storefront 99.9%; checkout 99.95%; listing p95 &lt;500ms; detail &lt;400ms; cart &lt;500ms; checkout &lt;1s excl. gateway; order processing 99% &lt;5s; payment webhooks 99% &lt;30s.

Recovery: RPO ≤5m; RTO critical ≤60m; reporting ≤4h; encrypted automated backups; monthly restore; quarterly DR.

Full detail: `ARCHITECTURE_DECISIONS_FROZEN.md` §1. Mirror: `traffic-capacity-model.md`.

---

## 4. Tenant / identity / MoR (FROZEN)

| Topic | Decision |
|-------|----------|
| Hierarchy | Platform → Tenant → Module → Zone → Vendor → Branch |
| Tenancy storage | Shared schema + `tenant_id` (path to dedicated DB later) |
| Customer identity | Global auth identity; tenant-scoped relationships |
| Merchant of record (default) | **Vendor is seller**; Vendora orchestrates marketplace/payments — legal validation required |
| Multi-vendor orders | Parent order + vendor suborders + linked payment allocations |
| Inventory reservation | At checkout confirmation; 10 min configurable TTL |

---

## 5–10. Flows, scaling, observability, security, deploy
Unchanged intent from prior assessment; critical transaction details now constrained by frozen decisions. Expand ERD after Order freeze. k6 load tests required before capacity claims. Ops console + threat model stubs remain in `docs/architecture/` and `docs/security/`.

---

## 11. Risk register (updated)

| ID | Item | Status |
|----|------|--------|
| D3 | Multi-vendor parent/suborders + allocations | **Frozen** |
| D4 | MoR default = vendor seller | **Frozen** (legal validation OPEN for launch jurisdiction) |
| D5 | Reserve at checkout confirm, 10m TTL | **Frozen** |
| D2 | Customer identity global+tenant-scoped | **Frozen** |
| D12 | Capacity/SLO/RPO/RTO planning targets | **Frozen** as targets |
| OPEN | Delivery fee split, coupon allocation, suborder reject, COD multi-vendor, branch selection, tax jurisdiction, pharmacy, SaaS billing provider | Order / Payment workshops |
| R-capacity | Targets ≠ proven capacity | Mitigate with k6 evidence |

---

## 12. Roadmap
1. Architecture freeze — **done**  
2. Order Management freeze — **done**  
3. Payment & Ledger freeze — **done**  
4. Inventory reservation/fulfilment core — **done**  
5. ERD + API approval — **current**  
6. Foundation CI/apps when owner authorizes

**Non-claim:** No production readiness or guaranteed 1,000-store capacity without measured evidence.
