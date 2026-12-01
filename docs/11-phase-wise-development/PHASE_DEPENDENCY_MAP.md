# Phase dependency map

Default sequence: 01 → 02 → 03 → 04 → 05 → 06 → 07 → 08 → 09 → 10 → 11 → 12 → 13 → 14 → 15 → 16 → 17 → 18 → 19 → 20.

Some work can be parallelized after interfaces are stable:
- UI design system can progress alongside Phase 02.
- Storefront shell can begin after API contracts and auth decisions are agreed.
- Mobile UX prototypes can begin before Phase 17, but production integration depends on stable APIs.
- Marketing/support specifications can be refined in parallel, but implementation depends on customer/order identity.

Never parallelize work that changes the same schema/API contracts without coordination.
