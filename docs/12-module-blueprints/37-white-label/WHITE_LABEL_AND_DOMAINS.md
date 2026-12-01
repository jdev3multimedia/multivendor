# Module: White-Label & Custom Domain Management

- Status: **frozen**
- Frozen date: 2026-11-05
- Depends on: Tenancy, SaaS entitlements, CMS, Settings, Email/notification branding
- One tenant marketplace = one brand on shared Vendora infrastructure

---

## Frozen decision summary

| Topic | Decision |
|-------|----------|
| Subdomain | Every tenant gets `{slug}.{platform-domain}` at launch |
| Custom domain | **Plan-gated.** Not on Starter. Tenant Admin adds hostname; must verify DNS |
| Verification | TXT or CNAME challenge before traffic is routed |
| SSL | Platform-managed. Preferred: Cloudflare custom hostnames. Fallback: Let’s Encrypt HTTP-01/DNS-01. No customer-uploaded private keys |
| Branding | Name, logo, favicon, primary color, email from-name, notification footer. Homepage via CMS sections |
| Legal | Tenant legal pages (CMS/Settings). Platform terms stay on the platform domain |
| Isolation | Host header resolves tenant. Never trust a client-supplied tenant id |
| Store domains | Per-store custom domains **later**. Launch is tenant marketplace domain only |
| Scripts | No custom JS/CSS injection (CMS freeze) |

---

## 1. Overview
Let each marketplace look and be addressed as its own brand while orders, money, and data stay tenant-scoped on the central platform.

---

## 2. Subfeatures
Brand profile; subdomain slug; custom domain add/verify/remove; SSL status (`pending`, `active`, `failed`); email and notification branding tokens; preview.

---

## 3. Actors
Super Admin: platform apex domain, SSL provider credentials, force-disable a domain.  
Tenant Admin: brand + custom domain if entitled.  
Customer: reaches storefront via resolved host.  
Vendor: sees tenant brand in vendor panel, not a separate vendor domain at launch.

---

## 4–8.
DB: `tenant_domains` (host unique, type=subdomain|custom, status, verified_at), `tenant_branding`.  
Resolution middleware: host → tenant before any query.  
UI: branding form, domain status, DNS instructions.  
Rules: slug immutable after first order or change requires redirect record; removing a domain does not delete tenant data.

---

## 9–14.
Integrations: DNS provider docs, Cloudflare/Let’s Encrypt adapter.  
Permissions: `tenants.branding.update`, `tenants.domains.manage` (entitlement-checked).  
Tests: unknown host 404; verified host scopes all APIs; custom domain denied when plan lacks feature; TLS status does not mark active before verification.  
Deferred: per-store domains, multi-brand inside one tenant, custom email sending domain (SPF/DKIM) beyond from-name.
