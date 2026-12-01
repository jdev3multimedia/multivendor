# Phase 01: Project foundation and reference audit

## Objective
Project foundation and reference audit.

## Work included
Create repository conventions, gather exact reference-version materials, establish feature inventory, product scope, business model, roles, assumptions and open decisions.

## Deliverables
Approved scope; evidence-backed feature matrix baseline; architecture decisions log; repository and CI skeleton.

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
No implementation claims of 6amMart parity without versioned evidence.

## Definition of done
- All in-scope requirements implemented or explicitly deferred with owner/reason.
- Migrations are reversible where practical and tested.
- API contracts and UI states documented.
- Permissions and tenant isolation verified.
- Tests pass in CI.
- No unresolved critical/high defects.
- Completion report approved.
