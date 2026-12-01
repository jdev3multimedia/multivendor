# Design system

## Surfaces
- **Platform panel + Vendor panel:** share one admin design system. Visual reference = **Shopify Admin** (tables, nav, buttons, badges, placement). Feature/IA reference remains the multi-module marketplace nav in `PLATFORM_PANEL_NAVIGATION.md`.
- **Storefront (Next.js):** separate conversion-focused language; do not force Shopify admin chrome onto the storefront.
- Do not design a third admin shell.

## Admin visual direction (Shopify-inspired)
Clean light admin UI. Neutral gray page/sidebar background, white content surfaces, restrained borders, high information density without visual noise.

### Tokens (baseline — refine in implementation)
| Token | Intent | Reference direction |
|-------|--------|---------------------|
| `--color-bg-app` | App canvas / sidebar | Light cool gray (~`#F1F1F1` / `#F6F6F7`) |
| `--color-bg-surface` | Cards, tables, panels | White (`#FFFFFF`) |
| `--color-bg-surface-hover` | Row/nav hover | Slightly darker gray |
| `--color-border` | Dividers, inputs, secondary buttons | Soft gray |
| `--color-text` | Primary text | Near-black |
| `--color-text-muted` | Secondary labels, meta | Medium gray |
| `--color-primary` | Primary CTA fill | Dark green or near-black primary (Shopify-like solid CTA); pick one brand primary and stick to it |
| `--color-primary-contrast` | Text on primary | White |
| `--radius-control` | Inputs, buttons | Small–medium (~6–8px), not pill-heavy |
| `--radius-badge` | Status pills | Fully rounded pills OK for **status badges only** |
| `--shadow-surface` | Content cards | Very subtle or hairline border preferred over heavy multi-layer shadows |
| `--space-*` | 4px scale | Tight admin spacing |
| `--font-sans` | Admin UI | Clean professional sans (not Inter-as-default-branding for storefront; admin may use a system/UI sans stack) |

Avoid: purple-on-white themes, glow effects, oversized rounded marketing cards in admin, emoji as UI.

## Accessibility
- Semantic HTML, keyboard navigation, visible focus rings.
- Contrast AA minimum for text and interactive states.
- Do not rely on color alone for payment/fulfillment status (dot + label).

## Responsive
- Desktop-first for admin density; collapse sidebar on smaller breakpoints.
- Tables: horizontal scroll or priority-column pattern; never crush critical columns.

## Shared states
Loading skeletons, empty states, inline validation, toast/banner errors, confirmations for destructive actions.
