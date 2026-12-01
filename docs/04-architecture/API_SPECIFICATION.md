# API specification

- Prefix APIs with `/api/v1`.
- Split by audience: **customer**, **vendor**, **delivery**, plus platform/admin as needed. Details: `CLIENT_APPS_AND_APIS.md`.
- Publish OpenAPI per audience and generate client types for Storefront web/app, Vendor app, Delivery Man app.
- Use consistent resource naming, pagination, filtering, sorting and error format.
- Validate all input server-side.
- Use authorization policies and module/zone/store scoping on every endpoint.
- Apply rate limits to authentication, search, checkout, location updates and public endpoints.
- Use idempotency keys for retryable writes (checkout, payment, assignment accept, status transitions).
- Version breaking changes.
- Document authentication, permissions, request/response examples, errors, webhooks, push event catalog and deprecation policy.
- Store API contracts in `openapi/` when implementation begins (`customer-v1.yaml`, `vendor-v1.yaml`, `delivery-v1.yaml`, …).

## Mandatory client coverage
| Client | API required |
|--------|----------------|
| Storefront (Next.js) + Storefront app | Customer API |
| Vendor panel + Vendor app | Vendor API |
| Delivery Man app | Delivery API (store-configured riders, assignment, push, status, COD, earnings) |

Do not ship a mobile app against undocumented ad-hoc endpoints. Contracts first (or with the same PR as the first handlers).
