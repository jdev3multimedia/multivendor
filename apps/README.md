# Applications

## Docs
Frozen management scopes: `docs/12-module-blueprints/`. Policy: `docs/00-start-here/DOCS_FIRST_POLICY.md`.

## Layout
- `apps/backend` — Laravel 12. Admin panel at `/admin`, vendor panel at `/vendor`, plus host-based tenant API. Storefront APIs and the Next.js app come after the panels.
- `apps/storefront` — Next.js starter only. It does not call Vendora APIs yet.
- `apps/backend-incomplete` — leftover from an interrupted Composer install. Safe to delete.
- `apps/storefront-mobile`, `apps/vendor-mobile`, `apps/delivery-mobile` — later

Run backend tests from `apps/backend`: `php artisan test`.
