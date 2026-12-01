# Module: Tax & Invoice Management

- Status: **frozen**
- Frozen date: 2026-11-05
- Depends on: Orders (tax per line/suborder), Payments, Vendors, Settings, `TAX_CURRENCY_I18N.md`
- Legal invoice is per suborder. The vendor is the seller. A parent receipt is not a tax invoice

---

## Frozen decision summary

| Topic | Decision |
|-------|----------|
| Engine | Multiple named taxes. India GST is the **first template**, not the only regime |
| Who configures | Super Admin publishes templates. Tenant Admin activates a template, rates, and series. Vendor keeps their tax profile and product tax code |
| Price mode | Tenant default **tax-exclusive** (tax added at checkout). Inclusive mode is allowed: the engine backs tax out of the shelf price and stores base + tax so the customer pays the shelf price |
| Commission | Tax is **outside** commissionable merchandise. Discount funding rules stay on the pre-tax base |
| Calculation | Server only. Snapshot rate, name, taxable base, amount, and currency on `order_item_tax_lines`. Later rate edits do not rewrite orders |
| Place of supply (GST template) | Compare customer delivery state with the fulfilling branch state. Same state: CGST + SGST. Different state: IGST. Pickup uses the pickup branch state as the customer state |
| Codes | HSN/SAC on the product. Tenant may require it before publish (default **off**) |
| Vendor tax id | GSTIN (or the regime’s seller tax id). Missing id: issue a **bill of supply** labeled as not a tax invoice. Tenant may require a tax id before the vendor can sell taxable goods (default **on**) |
| When the invoice is issued | Goods: when the suborder is **delivered**. Digital/service: when the suborder is **completed**. Prepaid orders may show a proforma before that. The number is allocated at issue |
| Number | Per vendor, per financial year: `{prefix}-{FY}-{sequence}`. Unique. Allocated under a row lock. Cancelled drafts do not reuse an issued number |
| Credit note | Issued when a return/refund reverses tax. Links to the original invoice. Same series family, separate sequence |
| Parent document | Customer receipt summarizes suborders. It does not replace vendor invoices |
| SaaS billing | Platform invoices to tenants use a **separate** platform series. They are not vendor order invoices |
| Money | Integer minor units. Each tax component on a line rounds half away from zero. No floats |
| E-invoice / IRP | **Off at launch.** PDF tax invoice only. Turning on a government IRP stays a legal go-live decision |
| Reports | Tax collected by rate and by vendor. Never sum mixed currencies |

---

## 1. Overview
Checkout and POS ask this module for tax, then store the result on the order. Invoices and credit notes are documents over those snapshots.

---

## 2. Subfeatures
Tax templates; rates with effective dates; product tax category; vendor tax profile; invoice and credit-note PDF; series settings; tax report export (audited).

---

## 3. Actors
Super Admin: templates, no silent edits to a tenant’s issued invoices.  
Tenant Admin: rates, series, “tax id required” toggle, reports.  
Vendor: tax profile, download own invoices.  
Customer: download invoices for their suborders and the parent receipt.

---

## 4–8.
DB: `tax_templates`, `tax_rates` (effective_from/to), `tax_categories`, `vendor_tax_profiles`, `order_item_tax_lines`, `invoices`, `invoice_lines`, `credit_notes`, `document_sequences`.  
API: internal `TaxCalculator`; `GET` invoice PDF for the owning customer, vendor, or tenant admin.  
UI: System Tax → Create / Setup, invoice list, vendor tax profile.  
Rules: inclusive and exclusive cannot both apply to one line. A line with no matching rate fails checkout when the category is taxable.

---

## 9–14.
Permissions: `tax.manage`, `invoices.view|issue`, `tax.reports.export`.  
Tests: intra-state vs inter-state GST fixtures; inclusive shelf price still pays the shelf price; historical order unchanged after a rate edit; invoice number unique under concurrency; missing GSTIN produces a bill of supply; credit note reverses the snapshotted tax only.  
Still open legally: whether the launch jurisdiction mandates e-invoice, and the exact filing calendar. Engineering does not file returns.
