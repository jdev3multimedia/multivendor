# Module: Security & Fraud Management

- Status: **frozen**
- Frozen date: 2026-11-05
- Depends on: Users, Audit, Payments, Coupons, Payouts, Wallets
- Launch posture: **detect and queue for review**. Do not auto-move money or auto-ban except login lockout

---

## Frozen decision summary

| Topic | Decision |
|-------|----------|
| Login lockout | After **5** failed passwords in 15 minutes, lock that account **30 minutes**. User can still reset via OTP/email. This is the only automatic block at launch |
| MFA | Already required for Super Admin and for Tenant roles that refund or release payouts (User freeze) |
| Signals | Record, do not auto-punish: new device + payout request, coupon velocity, many refunds, payment amount mismatch, self-referral flag, admin export of customers |
| Queue | `security_reviews` with status open / dismissed / confirmed. Confirmed cases are handled by a human (suspend user, hold payout, reject coupon) |
| Auto money actions | **None** at launch beyond rules already frozen (payment dispute hold, reservation release). No AI-initiated refund or payout |
| Sessions | Privileged users can list and revoke sessions/tokens |
| Step-up | Payout release, wallet adjustment approve, and bulk export re-check password or MFA |
| Appeals | Suspended vendor/user can open a support ticket. No silent permanent ban |
| IP reputation | Optional later adapter. Off at launch |

---

## 1. Overview
Give operators a review queue and session control so fraud is visible without the platform taking irreversible financial action by itself.

---

## 2. Subfeatures
Failed-login counter; device/session list; security review queue; alerts to Tenant Admin and Super Admin; link to audit events; manual suspend/reactivate.

---

## 3. Actors
Super Admin: platform-wide queue.  
Tenant Admin: own tenant queue and vendor suspend (already in Vendor module).  
Customer/vendor: see own sessions and can sign out other devices.  
No vendor access to other sellers’ risk scores.

---

## 4–8.
DB: `login_attempts`, `security_reviews`, `user_sessions`.  
Jobs: lockout expiry, alert on high severity.  
Rules: a review item stores evidence ids, not copies of card data.

---

## 9–14.
Permissions: `security.reviews.view|resolve`, `security.sessions.revoke`.  
Tests: lockout then unlock; review does not change ledger; tenant isolation; step-up required on payout release.  
Deferred: device fingerprint vendor, automatic payout freeze rules, chargeback ML.
