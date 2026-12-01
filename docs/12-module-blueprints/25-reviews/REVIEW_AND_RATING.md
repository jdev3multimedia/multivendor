# Module: Review & Rating Management

- Status: **frozen**
- Frozen date: 2026-11-05
- Depends on: Orders (verified purchase), Products, Stores, Delivery, Notifications, Moderation
- Admin must not silently change the star rating a customer submitted

---

## Frozen decision summary

| Topic | Decision |
|-------|----------|
| Who | Customer who **completed** the parent order (delivered suborders) may review **those** products, the store, and the delivery partner |
| Publish | **Auto-publish** verified-purchase reviews. Tenant can switch a storefront to **manual approval** |
| Report | Any user report hides the review until Tenant Admin approves or removes |
| Edit rating | Customer may edit within **7 days**; vendor/admin **cannot** overwrite stars. Admin may **hide** or **reject** with reason |
| Media | Images allowed; video **later**. Allowlist + size cap |
| Vendor reply | One public reply per review; does not change rating |
| Incentives | No reward that requires a positive score. Optional review-request notification is allowed (Notification freeze) |
| Aggregates | Average and count from **visible** reviews only; store on read model |
| Delivery rating | Separate from product stars; visible to Tenant dispatch, not as product social proof |

---

## 1. Overview
Trust content tied to real orders, moderated without rewriting scores.

---

## 2. Subfeatures
Submit product/store/delivery reviews; stars 1–5; text; photos; verified badge; report; vendor reply; admin hide/restore; aggregates; review request after delivery (delay default **24h**).

---

## 3. Actors
Customer: create/edit/report.  
Vendor: reply on own store/product reviews; see ratings.  
Tenant Admin: moderation queue, policy (auto vs manual).  
Delivery partner: sees own average only, not reviewer PII beyond first name if shown.

---

## 4–8.
DB: `reviews` (target type product|store|delivery), `review_media`, `review_reports`, `review_replies`. Unique (user, suborder item or store+order, type).  
API: customer create; public list visible only; admin moderate.  
Rules: cannot review items not in a completed suborder; one review per line.

---

## 9–14.
Notifications: `review.requested`.  
Permissions: `reviews.moderate`, `reviews.reply`.  
Tests: unverified purchase rejected; hide-on-report; admin cannot PATCH stars; tenant isolation; aggregate excludes hidden.  
Deferred: video reviews, AI spam scoring that auto-deletes, incentivized 5-star coupons.
