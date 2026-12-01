# Multi-tax, multi-currency and multi-language

Required platform capabilities (not optional polish).

## Multi-tax
- Support **multiple tax definitions** (Platform IA: System Tax → Create Taxes / Setup Taxes).
- Taxes may vary by: jurisdiction/zone/country/state, module, product category, customer type, and compound/inclusive vs exclusive pricing rules.
- An order may apply **one or more tax lines**; persist tax breakdown on order/invoice (rate, name, taxable base, amount, currency).
- Server-side calculation only; never trust client tax totals.
- Inclusive vs exclusive display must be consistent on storefront and invoices.
- India GST and other regimes need qualified configuration—do not hard-code a single tax.

## Multi-currency
- Support **multiple currencies** with ISO codes, minor units, symbol/position, and rounding mode.
- Every money amount is stored with an explicit **currency code** (never float).
- Platform may define enabled currencies; store/module may have a default selling currency.
- Orders, payments, refunds, commissions, subscription invoices, and ledger entries must be currency-aware.
- FX / conversion (if enabled): store rate source, rate timestamp, and converted amounts as snapshots—do not silently revalue historical orders.
- Payment gateways must be matched to supported currencies per provider capability.

## Multi-language
- Support **multiple languages** (Platform IA: Language Setup) including RTL where required.
- Translatable content: UI strings, categories, products, CMS pages, email/push templates, legal pages, meta data.
- APIs accept/return `Accept-Language` / locale param; admin and apps honor user/device locale with platform fallback.
- Store translations in structured tables or JSON with a clear fallback chain (requested → platform default → en).
- Do not concatenate untranslated fragments in user-visible strings.

## Cross-cutting rules
- Locale and currency preferences are user/store/platform settings with clear precedence.
- Reports can filter/group by currency; never sum mixed currencies without conversion policy.
- Automated tests cover multi-tax stacks, multi-currency checkout, and at least one RTL language smoke path.
