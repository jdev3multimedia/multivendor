# Module: Advertisement Management

- Status: **frozen**
- Frozen date: 2026-11-04
- Depends on: Catalog, Stores, Media, Finance (ad billing optional), Analytics events
- Distinguish: platform banners vs paid vendor ads vs third-party networks

---

## Frozen decision summary

| Topic | Decision |
|-------|----------|
| Launch | **Platform/Tenant-managed banners & placements** required |
| Sponsored products | **Phase 2** (schema-ready); vendors cannot self-serve paid ads at launch |
| Billing for ads | Deferred with sponsored products |
| Scheduling | Start/end, priority, placement, device (desktop/mobile creatives) |
| Targeting | Module, category, store, zone (optional) |
| Tracking | Impressions/clicks server-side; privacy-compliant |
| Approval | Tenant Admin publishes; Super Admin for platform-level |

---

## 2. Subfeatures (launch)
Banner CRUD for homepage, category, store, product, app, popup, search; creatives; schedule; status; analytics basic.

---

## 3–14.
DB: `ad_campaigns`, `ad_creatives`, `ad_placements`, `ad_events`.  
Customer serve API cached with tenant keys.  
Tests: schedule boundaries; tenant isolation; expired not served.  
Deferred: CPC/CPM billing, keyword targeting, third-party ad network mediation.
