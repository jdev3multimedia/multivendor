# Approved technology stack

- Laravel: central backend, API, Platform panel, and Vendor panel (super admin also handles tenant/marketplace admin in the Platform panel).
- PHP: version supported by the selected Laravel release.
- Next.js + React + TypeScript: customer storefront.
- Blade + Livewire: Laravel admin UI; Filament optional for admin CRUD.
- MySQL 8.4 LTS: primary relational database, subject to compatibility verification.
- Eloquent: persistence/ORM.
- Redis: cache, queues, rate limits and ephemeral coordination.
- Laravel Reverb: realtime where justified.
- Meilisearch: search service behind an adapter.
- React Native + Expo: mobile apps in a later phase.
- S3-compatible object storage: media and documents.
- Docker + Nginx: repeatable deployment.

Pin supported versions after compatibility checks. Do not blindly use latest major versions.
