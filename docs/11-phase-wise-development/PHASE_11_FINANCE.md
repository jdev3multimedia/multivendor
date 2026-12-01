# Phase 11: Payments, ledger and settlements

## Objective
Payments, ledger and settlements.

## Work included
Integrate selected gateways, webhooks, payment reconciliation, refunds, **order commissions** (including package-based rate overrides), **multi-tax** persistence, **multi-currency** ledger/settlements, vendor balances, payout approvals and settlement reporting. Leave subscription invoicing hooks ready for Phase 12 dual monetization.

## Deliverables
Sandbox-tested payment flows; ledger reconciliation; replay/idempotency tests.

## Dependencies
Follow the master roadmap and `docs/04-architecture/MODULE_DEPENDENCY_MAP.md`. Confirm upstream contracts before implementation.

## Required execution sequence
1. Read the relevant PRD, module specs, architecture and existing code.
2. Identify open decisions and risks.
3. Break work into small vertical slices.
4. Implement backend/database/API and UI as appropriate.
5. Add authorization and tenant isolation tests.
6. Add unit, feature, integration and E2E tests appropriate to scope.
7. Run regression tests.
8. Update documentation and feature parity matrix.
9. Produce a phase completion report.

## Special guardrail
Provider marketplace settlement capabilities must be verified.

## Definition of done
- All in-scope requirements implemented or explicitly deferred with owner/reason.
- Migrations are reversible where practical and tested.
- API contracts and UI states documented.
- Permissions and tenant isolation verified.
- Tests pass in CI.
- No unresolved critical/high defects.
- Completion report approved.
