# Security and tenant isolation checklist

- [ ] Threat model and data classification approved.
- [ ] Tenant resolution cannot be spoofed by request parameters.
- [ ] Tenant-scoped policies cover every resource.
- [ ] Cross-tenant IDOR tests exist for every major entity.
- [ ] Admin impersonation, if supported, is explicit and audited.
- [ ] Secrets stored outside source control.
- [ ] CSRF/CORS/session/token strategy documented.
- [ ] Password hashing and MFA policy defined.
- [ ] Upload MIME, size, content and storage controls implemented.
- [ ] Webhook signatures verified and replay protected.
- [ ] Rate limiting and abuse controls configured.
- [ ] PII access and retention policies documented.
- [ ] Dependency and container scans run in CI.
- [ ] Backup encryption and restore drill tested.
- [ ] Security incident response documented.
