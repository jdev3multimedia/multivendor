# Module: Delivery Management

- Status: **frozen**
- Frozen date: 2026-11-04
- Depends on: Orders (suborders), Zones, Maps, Users, Payments/COD, Notifications, Finance earnings
- Apps: Delivery Man app (`CLIENT_APPS_AND_APIS.md`)

---

## Frozen decision summary

| Topic | Decision |
|-------|----------|
| Modes | Platform fleet **and** store-configured vendor fleet; pickup; 3PL **later** |
| Assignment default | Auto: nearest available on-duty rider in zone with capacity; manual override by Admin/Vendor (own fleet) |
| Timeout | Offer TTL **60 seconds** default (configurable); then reassign |
| Push | Required on offer/assign (Firebase); durable in-app notification |
| Fees | Engine per Order freeze (per suborder); rider pay separate from customer fee |
| COD | Per suborder collection only (Order freeze) |
| Tracking | Customer sees assigned rider + status + map when consented |
| Earnings | Base + distance + incentives − penalties (contractual); payout via Finance hold rules or delivery-specific schedule (default align 7-day hold) |

---

## 1. Overview
Rider onboarding through assignment, tracking, POD, COD, earnings for platform and store fleets.

---

## 2. Subfeatures
### 2.1 Personnel
Register, approve, KYC/licence/vehicle, zones, activate/suspend, duty status, ratings, history.

### 2.2 Types
Platform fleet; vendor/store riders; pickup; (later) 3PL/independent.

### 2.3 Assignment
Manual; auto nearest/zone/capacity; scheduled; reject → requeue; timeout reassign. Store fleet only sees own store suborders.

### 2.4 Pricing (customer)
Uses Order/Zone fee engine — Delivery module supplies distance/ETA inputs.

### 2.5 Rider pay
Configurable base, per-km, incentives (daily/weekly targets, peak, zone), tips later.

### 2.6 Live tracking
Assignment, profile, ETA, status, map, contact — privacy/consent/retention.

### 2.7 App workflows
Online → offers → accept/reject → status → POD → complete/fail → earnings; device tokens; location throttled.

### 2.8 Reports
Completed/failed, avg time, reject rate, COD gaps, rider leaderboards.

---

## 3–14.
Actors: Tenant Admin dispatch; Vendor own fleet; Delivery app; Customer track.  
DB: `delivery_agents`, docs, `delivery_assignments`, `delivery_locations`, `delivery_earnings`, incentives, payouts.  
APIs: `/api/v1/delivery/*`; admin dispatch; customer tracking.  
Tests: push on assign; timeout; IDOR store fleet; COD per suborder.  
Deferred: batch multi-stop optimization; 3PL adapters; tips.
