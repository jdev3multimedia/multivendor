# Open decisions — resolve before implementation

## Resolved (high-signal freezes)
- Product, Architecture, **Order**, **Payment & Ledger**, **Inventory reservation/fulfilment core** — all frozen (see blueprints + `ARCHITECTURE_DECISIONS_FROZEN.md`).
- Payment defaults: Razorpay + Stripe + COD; platform-collect; platform bears MDR; 7-day hold; min payout ₹500; dual-control release; chargeback process defined.
- **ERD + API conventions approved** (2026-11-04). Foundation implementation authorized.

## Still open
1. Upstream 6amMart version package?
2. Admin UI shells / Filament?
3. When to offer DB-per-tenant?
4. Multi-tenant vendors?
5. **Legal MoR / payment-collection** confirmation for launch jurisdiction (engineering default frozen)
6. Enable connected-account split settlement later?
7. Enable tenant-owned gateway keys / vendor MDR pass-through later?
8. Returns: who approves/funds/executes per product type?
9. E-invoice / government IRP mandate for the launch jurisdiction? (PDF tax invoice and India GST template are frozen; filing is not)
10. Pharmacy defer or compliance track?
11. SaaS billing provider + export/deletion policy?
12. Pickup/3PL beyond platform+vendor fleet?
13. Day-1 apps vs later; locales; integrations set?
14. Domain/SSL automation?
15. Weighed goods full workflow?
16. Load-test evidence vs capacity targets?
17. Turn on “all-or-nothing checkout” by default? (default off)

## Next
Frozen this pass: Tax & Invoice.  
Foundation slice started: `apps/backend` health + tenant host resolution. Next build slice is the owner’s choice (auth and actor roles, or catalog). See `DOCS_FIRST_POLICY.md`.
