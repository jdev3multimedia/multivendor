# Module: CMS & Content Management

- Status: **frozen**
- Frozen date: 2026-11-05
- Depends on: I18n, Media storage, Settings (legal), Entitlements, Advertisement (banners may link)
- Storefront: Next.js renders **predefined sections** only

---

## Frozen decision summary

| Topic | Decision |
|-------|----------|
| Builder | Section-based homepage/pages (hero, category rail, store rail, product rail, banner, rich text, FAQ, HTML-**sanitized** text). **No arbitrary JS** and no raw script embeds |
| Who edits | Tenant Admin within plan; Super Admin provides platform templates |
| Languages | Every public page/section translatable; fallback to tenant default language |
| Legal | Terms, privacy, refund, cancellation required before storefront go-live (can live in CMS or Settings; CMS is the public renderer) |
| Blog | **Later** |
| Schedule | Draft / scheduled / published |
| Menus & footer | Tenant-managed; link to pages, categories, external URLs (https only) |
| SEO | Meta title/description per page and locale |
| Cache | Public pages cacheable per tenant + locale; invalidate on publish |

---

## 1. Overview
Tenant storefront content without giving editors the ability to inject scripts. Product/store merchandising rails read live catalog APIs.

---

## 2. Subfeatures
Pages, homepage composition, navigation menus, footer, FAQs, about/contact, legal pages, SEO fields, media library references, scheduled publish, multi-language.

---

## 3. Actors
Tenant Admin: edit content.  
Super Admin: templates and platform marketing site if any.  
Customer: read published content only.  
Vendor: no marketplace CMS (store “about” stays in Store module).

---

## 4–8.
DB: `cms_pages`, `cms_page_translations`, `cms_sections`, `cms_menus`, `cms_menu_items`, `cms_faqs`.  
APIs: public `GET /customer/cms/pages/{slug}`; admin CRUD.  
UI: page list, section editor (add/reorder), menu editor, preview.  
Validation: section type allowlist; sanitize rich text; reject `script`, `iframe` except approved map embeds later.

---

## 9–14.
Storage for images.  
Permissions: `cms.pages.manage`, `cms.menus.manage`, `cms.publish`.  
Tests: unpublished hidden; script stripped; locale fallback; tenant isolation.  
Deferred: blog, visual drag-canvas, A/B page tests, custom CSS injection.
