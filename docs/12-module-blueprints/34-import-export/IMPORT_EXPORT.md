# Module: Import & Export Management

- Status: **frozen**
- Frozen date: 2026-11-05
- Depends on: Catalog, Inventory, Orders, Permissions, Audit
- Large files run on the `imports-exports` queue, never inside the web request

---

## Frozen decision summary

| Topic | Decision |
|-------|----------|
| Limits | **10 MB** and **10,000 data rows** per file. Bigger jobs are rejected with a clear error |
| Formats | CSV and XLSX. UTF-8. Header row required |
| Import launch | Vendor: products, variants, branch stock, branch prices. Tenant Admin: coupons. **Categories are not imported by vendors** (Admin-only categories) |
| Export launch | Orders, products, inventory, payout statements. Customer PII export only with `customers.export` and an audit row |
| Duplicates | SKU unique per vendor. Duplicate row fails that row and continues the file |
| Validation | Dry-run flag processes without writes and returns a row error report |
| History | Keep file metadata and error report **30 days**, then delete the file. Do not keep customer exports longer |
| Permissions | Every export is checked server-side. A vendor export cannot include another vendor |

---

## 1. Overview
Bulk catalog and stock updates and permissioned downloads. The import worker calls the same domain services as the UI.

---

## 2. Subfeatures
Template download; upload; map columns; dry-run; commit; progress; failed-row file; export request; download link that expires in **1 hour**.

---

## 3. Actors
Vendor: own catalog and stock.  
Tenant Admin: coupons, tenant-wide order export.  
Super Admin: platform export, audited.  
Customer: no bulk export of other people.

---

## 4–8.
DB: `import_jobs`, `import_job_rows`, `export_jobs`.  
Idempotent job id. Re-upload is a new job.  
Poison rows never partially commit a row that failed validation.

---

## 9–14.
Permissions: `imports.products.run`, `exports.orders.run`, `customers.export`.  
Tests: oversize rejected; bad SKU reported; category column ignored for vendors; download token expires; cross-vendor rows rejected.  
Deferred: customer/vendor master import, image zip import, scheduled email reports.
