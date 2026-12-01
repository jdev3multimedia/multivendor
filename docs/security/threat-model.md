# Threat model (initial)

See production master prompt §13 and assessment §9. Expand with STRIDE per module before launch.

Top risks: cross-tenant IDOR, payment webhook spoofing, privilege escalation on refunds/payouts, secret leakage, unsafe uploads, cache/search tenant bleed.
