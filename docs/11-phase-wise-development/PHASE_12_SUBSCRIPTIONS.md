# Phase 12: Vendor/store subscription packages and entitlements

## Objective
Vendor/store subscription packages as a **required monetization path alongside commission** (reference IA: Subscription Package, Subscriber List, Settings).

## Work included
Packages/plans, trials, recurring billing, invoices, add-ons, usage meters, entitlements, proration policy, dunning, grace periods and suspension for stores/vendors. Wire package → **commission override** rules used at order settlement time (with Phase 11 ledger).

## Deliverables
Subscription lifecycle, server-side feature gating, and documented commission+subscription interaction for enrolled stores.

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
Define downgrade and expiry behavior.

## Definition of done
- All in-scope requirements implemented or explicitly deferred with owner/reason.
- Migrations are reversible where practical and tested.
- API contracts and UI states documented.
- Permissions and tenant isolation verified.
- Tests pass in CI.
- No unresolved critical/high defects.
- Completion report approved.
