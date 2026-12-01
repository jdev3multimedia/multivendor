# Admin UI patterns (Shopify-inspired)

Applies to **Platform panel** and **Vendor panel**.  
Evidence: Shopify Admin Orders screens (layout, tables, actions, badges).  
Feature labels/filters still follow marketplace IA (`PLATFORM_PANEL_NAVIGATION.md`).

## 1. App chrome / placement

```
┌─ Top bar ──────────────────────────────────────────────────┐
│ [Logo]     [========== Search  ⌘K ==========]  [🔔] [Avatar] │
├─ Sidebar ─┬─ Main ─────────────────────────────────────────┤
│ Context    │ Page title                 [Secondary] [Primary]│
│ switcher   │ Optional KPI metric cards row                   │
│            │ Tabs (status views)                             │
│ Nav items  │ Filter / search / columns / sort toolbar        │
│  + badges  │ ┌─ Data table card ───────────────────────────┐ │
│            │ │ ...                                         │ │
│            │ └─────────────────────────────────────────────┘ │
│ Settings*  │ Pagination                                      │
└────────────┴─────────────────────────────────────────────────┘
* Settings may sit at sidebar bottom (Shopify) and/or in marketplace System Management section.
```

### Top bar
- Centered / prominent global search with keyboard shortcut hint (`Ctrl+K` / `⌘K`).
- Right utilities: notifications, profile/avatar.
- Keep top bar thin; do not duplicate the whole primary nav in the top bar.

### Left sidebar
- Light gray background (not dark teal marketing admin).
- Icon + label rows; clear **active** state (subtle filled background, not loud color blocks).
- Count badges on items when useful (e.g. Orders `20`).
- Nested sub-items indented under the active parent (e.g. Drafts / Abandoned checkouts pattern → map to marketplace children like Refund Requests).
- Optional lower groups (Sales channels / Apps equivalents → modules, integrations) as collapsible sections.
- **Module / store context switcher** at top of sidebar (maps to Business Module switcher for Platform; store switcher for Vendor if multi-store).

### Main column
- Page title left; **actions right** on the same header row.
- Action order: secondary → menu → **primary** (e.g. Export, More actions, Create order).
- Primary button: solid filled (dark green or brand primary). Secondary: white/outline.
- Content sits on white **surface cards** over gray app background.

## 2. List page anatomy (Orders as archetype)

Use this for Orders, Stores, Products, Customers, Refunds, etc.

1. **Title + actions row**
2. **Optional metrics strip** — small KPI cards with sparkline optional (Orders, Items ordered, Returns, Fulfilled, Delivered…)
3. **View tabs** — status/segmentation: All | Unfulfilled | Unpaid | Open | Closed/Archived | …  
   Marketplace mapping: All, Scheduled, Pending, Accepted, Processing, On the way, Delivered, Canceled, Payment Failed, Refunded, Offline Payments, etc.
4. **Toolbar** — search (“Filter orders”), Filter, Columns, Sort, overflow; optional location/zone/module scope dropdown
5. **Data table** inside one surface card
6. **Pagination** bottom of card (`1–50`, prev/next)

## 3. Data tables

### Structure
- Checkbox column for bulk actions (first column).
- Sortable headers; muted header text; current sort indicated with chevron.
- Compact row height; hairline row dividers; row hover highlight.
- Sticky header recommended for long lists.
- Empty state inside the card (illustration optional; clear CTA).

### Columns (Orders example — adapt per entity)
| Column | Notes |
|--------|--------|
| Checkbox | Bulk select |
| Order | Bold ID (`#1746`); optional alert icon for issues |
| Date | Relative/friendly datetime secondary style |
| Customer | Name |
| Channel / Module | Optional |
| Total | Currency formatted (`₹4,130.00`) |
| Payment status | Badge/pill |
| Fulfillment / order status | Badge/pill |
| Items | Count or summary |

### Status badges
- Small **pills** with subtle tinted backgrounds.
- Prefer **dot + label** for payment (Paid = gray, Payment pending = orange/amber, Refunded = muted).
- Fulfillment e.g. Unfulfilled = warm yellow pill.
- Do not invent new badge colors per page; reuse a shared status token set.

### Bulk actions
When rows selected, replace/enhance toolbar with bulk action bar (Shopify pattern).

## 4. Buttons and controls

| Type | Look | Use |
|------|------|-----|
| Primary | Solid fill, white text | Create order, Save, Add new |
| Secondary | White/light + border | Export, Reset |
| Tertiary / plain | Text or subtle | More actions, Cancel |
| Destructive | Critical color, confirm modal | Delete, force cancel |
| Icon buttons | Quiet, bordered optional | Columns, Sort, overflow |

- Button height consistent; label case: sentence case (“Create order”), not SCREAMING.
- Don’t stack multiple primaries in one header.

## 5. Forms and settings pages
- Group fields in white cards with clear section titles (e.g. Basic Information).
- Labels above inputs; helper text muted.
- Sticky or footer **Reset** (secondary) + **Save** (primary) actions.
- Toggles for boolean settings (Maintenance mode) with short description.

## 6. Navigation mapping note
Keep **marketplace information architecture** (modules, zones, dispatch, deliveryman, etc.) from the Ferdill/6amMart reference, but render it with **Shopify Admin visual patterns** (light sidebar, tabbed list views, badge pills, header action placement). Do not copy Shopify feature set blindly; copy layout/component behavior.

## 7. Component checklist (build once, reuse)
- AppShell (top bar + sidebar + main)
- ContextSwitcher
- NavItem + NavBadge + NestedNav
- PageHeader (title + actions)
- MetricCard / MetricStrip
- ViewTabs
- FilterToolbar (search, filter, columns, sort, scope select)
- DataTable (checkbox, sort, bulk bar, empty, pagination)
- StatusBadge
- Button (primary/secondary/tertiary/destructive)
- ConfirmModal, Toast/Banner
- FormSection card, TextField, Select, Toggle

## 8. Explicit non-goals for admin UI
- Dark teal dense classic 6amMart skin as the default look
- Marketing hero layouts, large decorative gradients
- Card-for-everything dashboards that bury the table
- Pill-shaped primary nav items
