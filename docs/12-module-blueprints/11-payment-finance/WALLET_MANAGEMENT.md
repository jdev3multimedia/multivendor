# Module: Wallet Management

- Status: **frozen**
- Frozen date: 2026-11-05
- Depends on: Payment ledger, Orders, Returns, CRM
- Loyalty points are **not** this wallet (`REFERRAL_AND_LOYALTY.md`)

---

## Frozen decision summary

| Topic | Decision |
|-------|----------|
| Types | `customer_cash`, `customer_promo`, `vendor_payable` (view), `delivery_earnings` (view) |
| Vendor & rider “balances” | **Read models** of the finance ledger. Not a second source of truth and not withdrawable except via payout freeze |
| Customer cash wallet | Tenant setting, default **off**. When on: top-up via platform-collect gateways and spend at checkout |
| Cash-out | Customers **cannot** withdraw wallet cash to bank at launch |
| Promo credit | Issued by Tenant Admin only. Not withdrawable, not transferred, expires (default **90 days**) |
| Spend order | Promo first, then cash wallet, then external/COD. Promo cannot pay delivery fee unless Tenant enables (default **off**) |
| Refunds | Online refund stays on original method (Payment/Returns freeze). Refund **into wallet** only if the customer chooses it or the payment was wallet. COD collected stays a cash-refund record unless customer opts into wallet |
| Currency | One currency per wallet = tenant default. No FX inside the wallet at launch |
| Adjustments | Admin credit/debit requires a reason, audit, and a **second approver** (same dual-control idea as payouts) |
| Negative | Not allowed |

---

## 1. Overview
Customer stored value and promotional credit, plus display of vendor and rider earnings that already live in the ledger.

---

## 2. Subfeatures
Open wallet on first use; top-up; checkout debit; promo issue/expiry; history; admin adjustment with approval; liability report.

Checkout calls the wallet service inside the same order transaction as payment allocation. Clients cannot submit a wallet balance.

---

## 3. Actors
Customer: top-up, pay, history (own).  
Tenant Admin: enable wallet, issue promo, request adjustment.  
Second finance role: approve adjustment.  
Vendor/rider: view earnings only.  
Super Admin: platform liability totals, audited.

---

## 4–8.
DB: `wallets` (owner, type, currency), `wallet_entries` (append-only, signed amount), link `ledger_entry_id` when mirrored. Promo expiry job.  
Insufficient funds fails the debit; no partial silent clip.  
Promo and cash never net into one withdrawable number on statements; UI shows both.

---

## 9–14.
Permissions: `wallets.view`, `wallets.promo.issue`, `wallets.adjust.request|approve`.  
Tests: double-spend under concurrency; promo expiry; cannot cash out; promo excluded from vendor commissionable merchandise; tenant isolation.  
Deferred: peer transfer, bank withdrawal, multi-currency wallets.
