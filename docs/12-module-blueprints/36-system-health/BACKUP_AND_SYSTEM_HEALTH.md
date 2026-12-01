# Module: Backup & System Health Management

- Status: **frozen**
- Frozen date: 2026-11-05
- Depends on: MySQL, object storage, queues, observability
- Honors recovery targets in `ARCHITECTURE_DECISIONS_FROZEN.md`. These are planning targets until a restore drill produces evidence

---

## Frozen decision summary

| Topic | Decision |
|-------|----------|
| RPO | Database point-in-time recovery **≤ 5 minutes** |
| RTO | Critical commerce (storefront, checkout, payments, order APIs) **≤ 60 minutes**. Reporting **≤ 4 hours** |
| What is backed up | MySQL (full daily + continuous binlog/PITR) and object storage (versioning). **Redis is not a backup source** — cache and queues rebuild |
| Encryption | Backups encrypted at rest. Backup credentials are separate from the application DB user |
| Retention | Daily backups **35 days**. Monthly backups **12 months**. Then delete by policy |
| Restore drills | **Monthly** restore of the database onto a non-production host. **Quarterly** disaster-recovery exercise. Record pass/fail and elapsed time |
| Who | Super Admin views health and starts a restore request. Restore to production requires a **second approver** and an audit event |
| Maintenance mode | Super Admin can enable it. Storefront shows a branded notice. Webhooks and workers keep running unless explicitly paused |
| Clean database | Not a product button. Test data wipe exists only in non-production and is guarded |
| Health | `/health` checks app, MySQL, Redis, queue depth, failed jobs, storage, and last successful backup age. Alert if backup age **> 15 minutes** of WAL/binlog lag or a daily backup is missing |
| Logs | Application logs **30 days** hot. Audit and finance retention stay as frozen in Audit Logs |

---

## 1. Overview
Operators can see whether the platform is up and can recover data to the targets above. A green dashboard does not by itself mean production readiness.

---

## 2. Subfeatures
Health dashboard; backup job status; restore request with approval; maintenance mode; failed-job list with retry; deployment version display; incident note.

---

## 3. Actors
Super Admin: all of the above.  
Tenant Admin: status banner only when maintenance mode is on. No backup download.  
Vendors and customers: maintenance page only.

---

## 4–8.
DB: `backup_runs`, `restore_requests` (requested_by, approved_by, target, status), `maintenance_windows`.  
Backups live outside the application database. The app stores metadata and checksums, not the dump.  
UI: system health page in the platform panel.

---

## 9–14.
Permissions: `system.health.view`, `system.maintenance.toggle`, `system.restore.request|approve`.  
Tests: tenant admin cannot download a dump; restore without a second approver is rejected; Redis flush does not delete orders; maintenance mode blocks checkout and still accepts payment webhooks.  
Deferred: multi-region active-active, customer-initiated data export beyond privacy requests, automated failover.
