# Phase 17: Storefront, Vendor and Delivery Man apps

## Objective
Ship the three approved mobile clients against versioned Laravel APIs.

## Work included
- **Storefront app** (customer): auth, browse, cart/checkout handoff, orders/tracking, push, deep links.
- **Vendor app**: auth, new-order push, order processing, store open/closed, essential inventory/catalog ops as scoped.
- **Delivery Man app**: auth, duty/online, device tokens, **store-configured** assignment offers, push on new order/assignment, accept/reject, status updates, POD, COD, earnings; location with consent.
- Shared: offline/error handling, API clients from OpenAPI, app settings from backend, notification channel compliance.
- Align with Platform Firebase Notification / Notification Channels / App Settings.

## Deliverables
Release candidates for Storefront app, Vendor app, Delivery Man app; device test matrix; OpenAPI `customer` / `vendor` / `delivery` contracts green in CI.

## Dependencies
Customer/Vendor/Delivery APIs and order/delivery state machines must be stable (Phases 03, 10, 11, 13). Follow `CLIENT_APPS_AND_APIS.md` and `MODULE_DEPENDENCY_MAP.md`.

## Required execution sequence
1. Read the relevant PRD, module specs, architecture and existing code.
2. Identify open decisions and risks (launch timing of each app).
3. Break work into small vertical slices; **API contract + push event catalog before UI polish**.
4. Implement backend endpoints and apps as appropriate.
5. Add authorization and store-scope isolation tests (especially delivery IDOR).
6. Add unit, feature, integration and device tests appropriate to scope.
7. Run regression tests.
8. Update documentation and feature parity matrix.
9. Produce a phase completion report.

## Special guardrail
Delivery Man app must not work around missing APIs with admin credentials or broad order listing. Store-configured riders only see their store’s eligible jobs.

## Definition of done
- All in-scope requirements implemented or explicitly deferred with owner/reason.
- Migrations are reversible where practical and tested.
- API contracts and UI states documented.
- Permissions and store/module isolation verified.
- Push paths tested for assignment/offer events.
- Tests pass in CI.
- No unresolved critical/high defects.
- Completion report approved.
