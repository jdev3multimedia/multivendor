# Payments, ledger, commissions and settlements

## Capabilities
Payment intent/order creation, provider callbacks/webhooks, payment status reconciliation, refunds (including Refund Requests UI), offline payments handling, **platform commission** on marketplace orders, vendor payable balances (order total − commission − agreed fees), payout/disbursement requests/approval, settlement batches, delivery fee handling, **multi-tax** lines (System Tax create/setup), **multi-currency** amounts and settlements, disputes and financial reporting (Transactions & Reports). See also `TAX_CURRENCY_I18N.md`.

## Commission (required monetization path)
Works **together with** vendor subscriptions (`SAAS_SUBSCRIPTIONS.md`). Both paths are required product capabilities.

- Platform charges a configurable commission (by module, store, category, subscription package, or global rules—exact matrix still open).
- Effective rate may be reduced/waived by the store’s active subscription package; snapshot the rule used on each order.
- Settlements pay vendors **net of commission**; ledger must show gross, commission, fees, net payable, and delivery-related amounts distinctly.
- Commission rules are server-calculated; never trust client-supplied commission.
- Subscription invoice payments are recorded separately from order commission.

## Discount funding → commissionable amount (frozen with Product Management)
Platform Admin controls discount campaigns and chooses funding: **platform-funded**, **vendor-funded**, or **shared**. Commissionable base follows funding (platform-funded discount does not reduce vendor commissionable amount; vendor-funded does; shared splits). Persist funding breakdown; reverse correctly on refunds. Details/examples: frozen Product Management §2.11.

## Architecture defaults (frozen)
- MoR engineering default: **vendor is seller**; Vendora orchestrates payment (legal validation before production).
- Parent payment + allocations to vendor suborders; gateway-specific splits in adapters.
- See `docs/architecture/ARCHITECTURE_DECISIONS_FROZEN.md`.

Platform configuration entry points (reference IA): Business Settings → Payment / Refund / Disbursement; System Management → Payment Setup; top-nav Transactions & Reports.

## Accounting principles
- Maintain an auditable double-entry or otherwise formally reconciled ledger; choose and document the model with finance review.
- Never edit historical financial entries; post reversals/adjustments.
- Use integer minor units or DECIMAL with currency precision rules.
- Record provider references and idempotency keys.
- Reconcile internal records against provider statements.
- Separate payment received, funds available, payable, payout initiated and payout completed.
- Do not assume a gateway supports marketplace split settlements in every country/account.
