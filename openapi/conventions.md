# API conventions (pre-implementation)

- Prefix `/api/v1/{audience}/…` where audience ∈ `customer` | `vendor` | `delivery` | `platform`
- Auth: token-based for apps; session for admin as designed in Phase 03
- Idempotency-Key on: checkout confirm, pay, refund, payout release
- Errors: stable `code`, safe `message`, optional `details`
- Money: string decimal or integer minor units — pick one in ERD approval (recommend **integer minor units** + `currency`)
- Pagination: cursor for high-volume lists

## Critical customer flows to stub first
- `POST /customer/checkouts` start  
- `POST /customer/checkouts/{id}/confirm`  
- `POST /customer/payments`  
- `GET /customer/orders`  
- Webhooks `POST /webhooks/payments/{provider}`

YAML files to add when approved: `customer-v1.yaml`, `vendor-v1.yaml`, `delivery-v1.yaml`.
