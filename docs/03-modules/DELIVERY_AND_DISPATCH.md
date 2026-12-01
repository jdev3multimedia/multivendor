# Delivery and dispatch

## Operating model (approved)
Like Swiggy/Zomato delivery choice at store/order level:

1. **Platform delivery boys** — riders onboarded on the system; offered/assigned jobs via Dispatch + Delivery Man app (push notifications).
2. **Vendor-managed delivery** — store uses its own riders (**store-configured** deliverymen) or fulfills delivery itself under store policy.
3. Optional later: customer pickup; 3PL only if approved.

Fulfillment mode must be explicit on the order (and configurable in Business Settings / store settings). Do not assume every order uses platform fleet.

## Scope
Zones, fees, assignment, acceptance, reassignment, batching, proof of delivery, location consent, cash collection, failed delivery, returns and agent settlement.

Platform IA: Zone Setup; Dispatch Management; Business Settings → Deliveryman, Priority Setup, Disbursement.

## Store-configured delivery men
- Stores may attach their own delivery agents for vendor-managed mode.
- Assignment/offer algorithms must respect: fulfillment mode, store linkage, zone coverage, duty/online status, capacity, and priority rules.
- Delivery Man app is first-class for **both** platform and store fleets (scoped correctly). See `docs/04-architecture/CLIENT_APPS_AND_APIS.md`.

## Notifications (required)
When an order needs a rider (new offer/assignment, reassignment, cancel, cash reminder):
1. Persist an in-app notification for the deliveryman.
2. Send push via Firebase/APNs pipeline.
3. Optionally publish realtime if connected.
Push failure must not lose the assignment; app sync must recover.

## Delivery Man app workflows
Go online → receive offers/assignments → accept/reject → status updates → POD → complete/fail → earnings.

Live tracking must respect consent, retention, permissions and mobile OS background-location constraints.
