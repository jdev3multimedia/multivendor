# OpenAPI contracts

Store versioned OpenAPI YAML files here, split by audience when implementation begins:

- `customer-v1.yaml` — Storefront web + Storefront app
- `vendor-v1.yaml` — Vendor panel/app
- `delivery-v1.yaml` — Delivery Man app (assignments, push events, status, COD, earnings)

Define auth, scopes, request/response schemas, error formats, pagination, idempotency, webhook signatures and push event catalog. Generate/validate contracts in CI once API implementation begins. See `docs/04-architecture/CLIENT_APPS_AND_APIS.md`.
