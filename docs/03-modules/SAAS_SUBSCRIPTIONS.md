# Subscriptions and entitlements

## Two required layers
1. **SaaS subscriptions (tenant → platform)** — Super Admin plans (Starter/Growth/Professional/Enterprise): limits on vendors/stores/products/staff/storage/API/orders; feature flags (custom domain, advanced reports, white-label, etc.). Enforced in Laravel.
2. **Vendor/store subscriptions (inside a marketplace)** — alongside **commission**; both supported.

| Vendor mode | Meaning |
|-------------|---------|
| Commission only | Per-order commission; free/no package |
| Subscription only | Package fee; commission may be 0 per rules |
| Both | Package fee + commission (possibly discounted by package) |

Optional later: customer-facing product/service subscriptions sold by vendors (capability-gated).

Exact defaults are configurable. Deep freeze: upcoming `12-module-blueprints` Subscription workshop.

## Capabilities
Plans/packages, trials, recurring billing, invoices, taxes, add-ons, usage metering, feature entitlements, limits, upgrades, downgrades, proration policy, failed payment retries, grace periods, suspension, cancellation, reactivation and audit history.

Platform Subscription Management IA: Subscription Package, Subscriber List, Settings.

## Entitlements
Entitlements must be enforced server-side. Hiding a button is not enforcement. Define behavior when a limit is reached and whether existing data remains readable after plan downgrade or expiry.

## Interaction with commission
- Package settings may define commission override (fixed %, tiered, or exempt).
- Order settlement reads the **effective commission rule** at order time (snapshot on the order/ledger)—do not recalculate historical orders when the plan changes later.
- Subscription invoice revenue and commission revenue are separate ledger streams.
