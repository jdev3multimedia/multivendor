# Phase 05: Business modules, zones and platform configuration

## Objective
Business modules, zones, and platform configuration for the multi-module marketplace (no separate tenant admin panel).

## Work included
Implement Business Module Setup (add/list/enable modules), Modules context switcher scoping, Zone Setup, Business Settings shell (Business Info and related tabs as contracted), branding/maintenance mode, and scope resolution middleware. Vendor subscription entitlements may stub to Phase 12.

## Deliverables
End-to-end module/zone configuration; trusted scope resolution; cross-module/store isolation test suite.

## Dependencies
Follow the master roadmap and `docs/04-architecture/MODULE_DEPENDENCY_MAP.md`. Confirm upstream contracts before implementation. IA: `docs/02-ux/PLATFORM_PANEL_NAVIGATION.md`.

## Required execution sequence
1. Read the relevant PRD, module specs, architecture and existing code.
2. Identify open decisions and risks.
3. Break work into small vertical slices.
4. Implement backend/database/API and UI as appropriate.
5. Add authorization and module/zone/store isolation tests.
6. Add unit, feature, integration and E2E tests appropriate to scope.
7. Run regression tests.
8. Update documentation and feature parity matrix.
9. Produce a phase completion report.

## Special guardrail
Do not trust client-supplied module_id / zone_id / store_id as authorization. No separate tenant admin UI.

## Definition of done
- All in-scope requirements implemented or explicitly deferred with owner/reason.
- Migrations are reversible where practical and tested.
- API contracts and UI states documented.
- Permissions and tenant isolation verified.
- Tests pass in CI.
- No unresolved critical/high defects.
- Completion report approved.
