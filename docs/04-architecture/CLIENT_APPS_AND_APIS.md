# Client apps and APIs

## Approved clients
Laravel remains the sole business-logic and data authority. All clients use versioned HTTP APIs (and push/realtime channels where justified).

### Web panels
| Client | Tech | Audience |
|--------|------|----------|
| Platform panel | Laravel (Blade/Livewire/Filament) | Super admin / platform staff |
| Vendor panel | Laravel | Vendor owner / staff (desktop ops) |
| Storefront (web) | Next.js | Customers |

### Mobile / app clients (approved)
| App | Audience | Notes |
|-----|----------|-------|
| **Storefront app** | Customer | Browse, cart, checkout, track orders, account; consumes **Customer API** |
| **Vendor app** | Vendor/store staff | Orders, catalog/inventory ops, store status; consumes **Vendor API** |
| **Delivery Man app** | Delivery agent | Assignments, accept/reject, navigation status, COD, earnings; consumes **Delivery API** |

Preferred mobile stack: React Native + Expo (Phase 17), unless a later decision changes this. Web storefront (Next.js) and Storefront app share the same Customer API contracts.

## API surfaces (`/api/v1/...`)
Separate route groups / guards by audience. Do not reuse admin session cookies for mobile apps; use token auth (e.g. Sanctum / Passport—choose in Phase 03) with device registration for push.

| Prefix (recommended) | Client |
|----------------------|--------|
| `/api/v1/customer/...` | Storefront web + Storefront app |
| `/api/v1/vendor/...` | Vendor panel (where API-driven) + Vendor app |
| `/api/v1/delivery/...` | Delivery Man app |
| `/api/v1/platform/...` or session web routes | Platform panel (may be primarily server-rendered + limited JSON) |
| `/api/v1/public/...` | Unauthenticated catalog/content as needed |

All mutating financial/order endpoints require idempotency keys where retries are expected. Every endpoint enforces role + module/zone/store scope server-side.

Publish OpenAPI per audience under `openapi/` (e.g. `customer-v1.yaml`, `vendor-v1.yaml`, `delivery-v1.yaml`).

---

## Delivery Man app — required API capabilities

Delivery men are **store-configured** (and/or platform fleet per Business Settings). Assignment rules must honor store ↔ deliveryman linkage, zone, and module.

### Identity & device
- Register / login / logout / refresh
- Profile, vehicle/docs as required by policy
- Register/unregister **FCM/APNs device token**
- Online/offline (duty) toggle
- App config (support contacts, map keys via backend policy, feature flags)

### Availability & zone
- Set duty status
- Update live location (throttled, consented, retention-compliant)
- Read assigned zones / current store attachments

### Order assignment & notifications
- Receive **push notification** when a new delivery is offered or assigned (Firebase Notification config in Platform System Management)
- Optional websocket/realtime channel for assignment updates when app is foregrounded
- List: new/pending offers, active jobs, completed history
- **Accept** / **reject** (with reason codes) within timeout rules from Business Settings → Deliveryman / Priority Setup
- Read order details needed for delivery only (customer phone masking rules, address, items summary, payment type, COD amount)

### Fulfillment lifecycle
- Status transitions allowed for delivery role only, e.g. picked up / on the way / arrived / delivered / failed (map to order state machine; never invent statuses in the app)
- Proof of delivery: photo/OTP/signature as configured
- Failed delivery / return-to-store flows
- Cash collection confirmation for COD; mismatch handling

### Money & history
- Earnings / incentives summary (read models)
- Disbursement/payout status views if entitled
- Notification inbox / read state

### Security rules
- A delivery man may only see orders assigned or offered to them (or their store fleet queue per policy)—no IDOR across stores
- Store-configured deliverymen cannot access other stores’ jobs
- Location endpoints rate-limited; historical location not exposed to unauthorized roles

---

## Storefront app — Customer API (summary)
Auth, profile, addresses, modules/stores/products search, cart, checkout, payments result, order history/tracking, coupons, notifications, support entry points. Same contracts as Next.js storefront.

## Vendor app — Vendor API (summary)
Auth, store profile/status (open/closed), order list/detail, accept/reject/process, inventory adjustments as entitled, basic catalog ops if in scope, push for new orders, earnings snapshot. Desktop Vendor panel may expose richer tools; app covers high-frequency mobile ops first.

## Push & realtime
- Platform configures Firebase (and related) under System Management → 3rd Party & Configurations → Firebase Notification
- Notification Channels settings govern which events fan out to which app audiences
- Critical delivery events must be durable (DB notification + push); realtime is enhancement, not sole delivery mechanism
