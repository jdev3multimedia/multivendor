# Testing strategy

Layers:
- Unit tests for domain calculations and state transitions.
- Feature/API tests for validation, authorization and tenant scoping.
- Integration tests for MySQL, Redis, storage and provider adapters.
- Contract tests for OpenAPI and storefront API usage.
- E2E tests for customer, vendor, admin and delivery journeys.
- Concurrency tests for inventory reservations, checkout and payouts.
- Security tests for IDOR, tenant leakage, privilege escalation, webhook replay and upload abuse.
- Regression suite for every completed parity feature.

Critical journeys:
1. Tenant signup → plan selection → tenant provisioning.
2. Vendor application → approval → store activation.
3. Product creation → approval → publication.
4. Customer multi-vendor cart → checkout → payment → split orders.
5. Vendor fulfillment → delivery → completion.
6. Refund/cancellation → ledger reversal → vendor balance adjustment.
7. Subscription renewal failure → grace period → entitlement restriction.
8. Cross-tenant resource access attempt → denied and audited.
