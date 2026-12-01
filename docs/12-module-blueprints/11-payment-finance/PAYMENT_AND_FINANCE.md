# Module: Payment & Finance Management

- Status: **frozen**
- Frozen date: 2026-11-04
- Depends on: Frozen Order Management, Architecture, Product discount funding, Tax, Wallets
- Enables: Capture/refund, commission, payouts, reconciliation, SaaS billing hooks
- Constraints: `ARCHITECTURE_DECISIONS_FROZEN.md`, `ORDER_MANAGEMENT.md`

Legal MoR validation for launch jurisdiction remains a **go-live gate**, not an excuse to leave engineering undefined.

---

## Frozen decision summary

| Topic | Decision |
|-------|----------|
| Launch online gateways | **Razorpay** (primary, India-ready) + **Stripe** (international) via adapters; COD always available as offline method |
| Collection model (launch) | **Platform-collect** (platform merchant account) → orchestrate → settle vendors via ledger/payouts. Connected-account / split APIs = adapter later, domain unchanged |
| Tenant-own gateway keys | **Not at launch** (platform credentials only); schema-ready for later entitlement |
| Parent payment | One PaymentIntent/charge on **parent**; `payment_allocations` to suborders by payable share at confirm |
| Capture | Prefer **auto-capture** on success; authorize-then-capture only if gateway+method requires |
| Reservation link | Pay success → commit stock; fail/expire → release (Order freeze) |
| Commission base | Configurable rate matrix; default base = **commissionable merchandise** after funding rules (Product §2.11); delivery fee commissionable only if Tenant policy enables (default **off**) |
| Gateway fees | **Platform bears** gateway MDR/fees at launch (ledger expense); do not deduct from vendor payable unless Tenant later enables “pass-through fees” policy (default off) |
| Payout hold | **7 days** after suborder `completed`/`delivered` (Tenant-configurable 0–30); then pending → available |
| Min payout | Tenant-configurable; default **₹500** (or currency equivalent) |
| Payout approval | Vendor requests OR auto-schedule weekly; **Tenant Admin approve/release** for first launch (dual control) |
| Refunds | Allocation-level; reverse commission + funding; online → gateway refund; COD → cash/ledger adjustment |
| Chargebacks / disputes | **Platform ops owns gateway dispute process**; financial impact allocated to responsible vendor suborder after investigation; vendor payable may be held/reversed; customer communication coordinated by Tenant Support |
| Idempotency | Idempotency-Key on pay/refund; webhook `provider_event_id` unique per gateway |
| SaaS billing | Separate ledger stream from marketplace order money; same gateway adapters OK |

---

## 1. Module overview
All money movement: gateways, transactions, allocations, commissions, discount funding, COD, refunds, chargebacks, vendor payouts, reconciliation, reports. Dual monetization: order commission + subscriptions.

---

## 2. Subfeatures

### 2.1 Gateway management
- Adapters implement `PaymentGatewayInterface` (create intent, confirm, refund, verify webhook, fetch status).
- Config: credentials (encrypted), webhook secret, test/live, currencies, methods, status.
- Launch enabled: Razorpay, Stripe, COD. Others addable without changing Orders.
- No Razorpay/Stripe imports inside Order domain services.

### 2.2 Parent payment + allocations
At checkout confirm:
1. Compute parent payable (sum suborder merchandise + tax + delivery − discounts).  
2. Create `payments` row (parent) + `payment_allocations` (one per suborder, amounts snapshotted).  
3. Online: create provider intent for parent total.  
4. COD: mark method COD; each allocation `cod_amount` = suborder COD payable.  

On capture webhook: mark payment `captured`; each allocation `captured`; post ledger; commit reservations.

### 2.3 Transaction states
`initiated` → `pending` → `authorized` → `captured` | `failed` | `cancelled` → `partially_refunded` | `refunded` → `disputed` (chargeback open).

Persist: internal ID, parent order, allocations, customer, tenant, gateway, provider IDs, amount, currency, method, status, failure reason, raw event refs (safe storage).

### 2.4 Commission posting
On suborder payment capture (or COD accepted):
- Read line funding snapshots → commissionable amount.  
- Apply rate (global/vendor/category/product/package override).  
- Post: Dr Vendor payable gross / Cr Commission revenue / adjust for funding subsidy per Product rules.  
- Delivery fee: vendor keeps fee by default (no commission) unless policy on.  

Never recalculate historical commission from live rates.

### 2.5 Discount funding ledger
| Funding | Ledger effect (conceptual) |
|---------|----------------------------|
| Platform-funded | Platform discount subsidy expense; vendor commissionable stays pre-discount |
| Vendor-funded | Reduces vendor merchandise; commission on reduced base |
| Shared | Split subsidy vs vendor reduction per snapshot |

### 2.6 Refunds
- Request on suborder/line; approve per permissions.  
- Cap ≤ captured allocation remaining.  
- Reverse stock per Inventory rules; reverse commission/funding proportionally.  
- Online: gateway refund (full/partial).  
- COD: if not collected, cancel COD; if collected, record cash refund obligation.  
- Parent payment status rolls up to partially_refunded/refunded.

### 2.7 Chargebacks (frozen process)
1. Gateway dispute webhook → payment `disputed`; hold vendor available for that allocation.  
2. Platform Finance/Support case; gather evidence (order, POD, chat).  
3. Outcome won → release hold.  
4. Outcome lost → debit vendor payable / reclaim; platform may absorb only if fault is platform-side (documented).  
5. Full audit trail; no silent balance edits.

### 2.8 Vendor payouts
- States: `pending_earnings` → (after hold) `available` → `payout_requested` → `approved` → `paid` / `failed` / `rejected`.  
- On-hold for disputes/refunds.  
- Batches via bank/UPI/manual; store provider payout refs.  
- Dual control: request ≠ release permission.

### 2.9 COD reconciliation
Per suborder collection expected vs recorded; exceptions queue; delivery partner cash liability until remitted.

### 2.10 Reconciliation
Daily job: internal captures/refunds/fees vs gateway settlement file; unmatched → exception queue for Finance.

### 2.11 SaaS subscription charges
Separate invoices/subscriptions; do not mix into vendor order payable. Dunning per Subscription module.

---

## 3. Actor functionality
### Super Admin — platform gateway credentials, cross-tenant finance tools, SaaS collection.
### Tenant Admin — commission matrix, hold/min payout, approve payouts, refunds, reconciliation UI (no raw secret export).
### Vendor — balances, statements, payout requests.
### Customer — pay, see refund status.
### Delivery — COD collect confirm for assigned suborder only.

---

## 4. Automations
Webhook consumers; reservation commit/release hooks; commission post on capture; hold→available scheduler; weekly payout batch (optional); reconciliation; dispute hold; SaaS dunning; alerts on webhook lag &gt; SLO.

---

## 5. Database (candidate)
`payment_gateways`, `payments`, `payment_allocations`, `payment_attempts`, `payment_webhook_events` (unique provider_event_id), `ledger_accounts`, `ledger_entries`, `commissions`, `payout_requests`, `payout_batches`, `settlement_exceptions`, `payment_disputes`.

Ledger accounts (minimum): Platform cash/clearing, Customer clearing, Vendor payable, Commission revenue, Platform discount subsidy, Gateway fee expense, COD clearing, Tax clearing (as needed), SaaS revenue.

---

## 6. APIs
Customer: create/confirm payment, payment status.  
Webhooks: `/api/v1/webhooks/payments/{provider}`.  
Vendor: balance, payout request.  
Admin: refund, payout approve/release, reconcile.  
Idempotency-Key required on pay/refund/payout release.

---

## 7. UI pages
Transactions, allocations, gateways (platform), commissions, payouts queue, disputes, reconciliation exceptions, COD desk, reports (Shopify-pattern tables).

---

## 8. Validation & invariants
- Allocation sum = parent payable (within rounding policy; define minor-unit remainder to platform).  
- Webhook signature mandatory.  
- No double capture; no refund &gt; remaining.  
- Currency match order.  
- Tenant isolation on all finance rows.

**Rounding:** allocate minor units largest-remainder method; leftover 1 minor unit to platform clearing.

---

## 9. Integrations
Razorpay, Stripe adapters; bank payout file/API later; accounting export optional.

---

## 10. Permissions
`finance.payments.view`, `finance.refund.request|approve`, `finance.payouts.request|approve|release`, `finance.gateways.manage` (Super Admin), `finance.commissions.manage`, `finance.reconcile`, `finance.disputes.manage`.

---

## 11. Reports
Collected, refunded, failed, gateway mix, MDR expense, commission, vendor payable, payouts, COD outstanding, dispute losses, SaaS revenue — never sum mixed currencies without FX policy.

---

## 12. Testing
- Parent capture → N allocations posted.  
- Funding × commission matrix (platform/vendor/shared).  
- Reject suborder → allocation refund + commission reverse.  
- Webhook replay idempotent.  
- Late pay after TTL paths.  
- Chargeback hold/release/loss.  
- Payout dual-control.  
- Concurrent payout + refund race.  
- Tenant IDOR on payments.

---

## 13. Cross-module
Orders, Inventory reservations, Tax, Wallets, Subscriptions, Delivery COD, Notifications, Reports, Audit.

---

## 14. Deferred (not blocking freeze)
- Stripe Connect / Razorpay Route split settlement  
- Tenant-owned merchant credentials  
- Vendor-absorbed MDR policy  
- Instant payouts  
- Multi-currency FX settlement engine depth  

---

## Next workshop
**Inventory & Fulfilment detail** — reservation rows, commit/release, branch stock movements, weighed goods stub, alignment with Order+Payment freezes. Then ERD/API approval.
