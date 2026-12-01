# Architecture Decision Records

## ADR-0001 — Modular monolith first
Status: **accepted**  
Laravel modular monolith; extract services only with measured need.

## ADR-0002 — Shared schema multi-tenancy
Status: **accepted** (launch default)  
Shared MySQL 8.4 + `tenant_id`; path to dedicated DB for large/regulated tenants.

## ADR-0003 — Product catalogue rules
Status: **accepted** (Product Management freeze)  
SKU per vendor; launch types; moderation; branch pricing; Admin categories; discount funding.

## ADR-0004 — Merchant of record (engineering default)
Status: **accepted** with legal validation gate  
Vendor is seller; Vendora orchestrates marketplace checkout/payments/commissions/settlements. Legal MoR for launch jurisdiction must be confirmed before production payments.

## ADR-0005 — Inventory reservation at checkout confirmation
Status: **accepted**  
No reserve on add-to-cart; validate at checkout start; atomic reserve on confirm; 10-minute configurable TTL; MySQL transactions; Redis never sole SoT.

## ADR-0006 — Customer identity
Status: **accepted**  
Global authentication identity; tenant-scoped customer relationships, loyalty, and order ownership; vendor data isolation.

## ADR-0007 — Multi-vendor parent/suborders + payment allocations
Status: **accepted**  
One parent order; vendor suborders; linked payment allocations; adapter-specific gateway split behavior; independent vendor settlement.

## ADR-0008 — Capacity / SLO / RPO / RTO planning targets
Status: **accepted as planning targets**  
See `ARCHITECTURE_DECISIONS_FROZEN.md` §1. Not a capacity guarantee until load-tested.

## ADR-0009 — Order Management operational rules
Status: **accepted**  
See frozen `docs/12-module-blueprints/03-order-management/ORDER_MANAGEMENT.md`: per-suborder delivery fees; proportional coupon allocation; reject-one continues others; COD per suborder; tax/invoice per suborder; nearest-branch selection; separated state machines.

## ADR-0010 — Payment & ledger defaults
Status: **accepted**  
Razorpay + Stripe + COD; platform-collect at launch; parent intent + allocations; platform bears MDR; 7-day payout hold; dual-control payouts; chargebacks handled by platform ops with vendor financial impact after investigation. Legal MoR validation remains a go-live gate. See `PAYMENT_AND_FINANCE.md`.

## ADR-0011 — Inventory reservation mechanics
Status: **accepted**  
Branch+SKU stock; reserve on confirm; TTL release; commit on pay; MySQL conditional updates. See `INVENTORY_AND_FULFILMENT.md`.
