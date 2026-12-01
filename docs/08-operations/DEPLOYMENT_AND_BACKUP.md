# Deployment, operations and backup

Define local, staging and production environments separately. Use immutable deployment artifacts, secrets management, HTTPS, least-privilege database users, private network access, queue workers, scheduler, health checks and structured logs.

Backups follow the frozen module `docs/12-module-blueprints/36-system-health/BACKUP_AND_SYSTEM_HEALTH.md` and the recovery targets in `ARCHITECTURE_DECISIONS_FROZEN.md`:
- RPO ≤ 5 minutes; critical RTO ≤ 60 minutes; reporting RTO ≤ 4 hours.
- Automate encrypted database backups with point-in-time recovery, plus object-storage versioning.
- Redis is cache and queues, not a backup source.
- Monthly restore test and quarterly disaster-recovery exercise.
- Keep backup credentials separate from application credentials.

Production checklist includes migrations, queue workers, scheduler, cache, storage, TLS, monitoring, alerting, rate limits, log retention, rollback plan and incident contacts.
