# Module: Marketing Control Center

- Status: **frozen**
- Frozen date: 2026-11-05
- Depends on: Coupons, Flash Sales, Ads, Notifications, CRM segments, Referral/Loyalty
- Does not invent a second discount engine. Child modules keep funding and checkout rules

---

## Frozen decision summary

| Topic | Decision |
|-------|----------|
| Role | One calendar and measurement view over coupons, flash sales, banners, and message campaigns |
| Launch channels | Email, SMS, WhatsApp, push, in-app. Same consent rules as Notifications |
| Targeting launch | Tenant segment, zone, store. Device and purchase-history rules **later** |
| Who sends | Tenant Admin. Vendor may **nominate** a product or store; Admin publishes |
| Discounts | Creating a send does not create a price. Coupons and flash sales remain the only discount objects |
| Schedule | `draft` → `scheduled` → `active` → `paused` → `completed` or `cancelled` |
| Measurement | Sent, delivered, clicks (if link), orders attributed by campaign id on the parent order, discount cost, net sales. No mixed-currency totals |
| Frequency | A customer gets at most **one marketing message per channel per day** unless the message is transactional |

---

## 1. Overview
Operators plan campaigns in one place. Execution stays in Notifications, Coupons, Flash Sales, and Ads so commission and consent stay consistent.

---

## 2. Subfeatures
Campaign record with type (`banner`, `coupon`, `flash`, `message`), audience, schedule, linked child id, status, and result counters.

---

## 3. Actors
Tenant Admin: create and measure.  
Super Admin: platform templates only, not tenant customer lists.  
Vendor: nominate.  
Customer: receives only opted-in marketing.

---

## 4–8.
DB: `marketing_campaigns` (tenant_id, type, child_type, child_id, segment_id, zone_id, starts_at, ends_at, status).  
Orders may store `marketing_campaign_id` when a coupon or flash from that campaign is used.  
UI: calendar list, create wizard that deep-links to the child module, results table.

---

## 9–14.
Permissions: `marketing.campaigns.manage`, `marketing.campaigns.measure`.  
Tests: promo send blocked without consent; daily cap; vendor cannot publish; attribution does not change commission math.  
Deferred: multi-touch journeys, lookalike audiences, ad-network bidding.
