# ADR-0057: WooCommerce invoice printing as a small free module

- Status: Accepted
- Date: 2026-12-31
- Requirements: R129, R130, R131
- Amends: ADR-0033 (invoices were listed there as a Feature candidate), ADR-0018 (settings fields)

## Context

The owner runs a small standalone plugin, "OptiKit WooCommerce Invoice" (v1.2.9, one site), that prints a Persian sales invoice. A review (2026-12-31) found a good visual base but real bugs: the invoice rendered twice on the classic thank-you page, line totals did not match unit price × quantity with a coupon, fees were missing, the buyer's province printed as a code, several settings did nothing, numbering ran `ALTER TABLE` on every order, there was no HPOS declaration, uninstall or privacy support, and everything was hard-coded Persian, RTL and Jalali. The review proposed a large Feature with presets, packing slips, PDF in Pro and many settings.

The owner narrowed the scope: "we just want an invoice printing plugin". OptiKit's goal for invoices is no bigger than that.

## Decision

1. **Module, not Feature.** Invoice printing is the `invoices` module (category WooCommerce, requires WooCommerce 8.9). It has no list or edit screens, no records to manage, no own capabilities (it uses WooCommerce's `edit_shop_orders` and `view_order`) and no REST resources, so ADR-0033's Feature criteria do not apply. Its numbers live in one small table owned by the module.
2. **Everything free, deliberately small.** No credit notes, proforma invoices, extra templates, accounting export, Moadian (Iranian tax system) integration or PDF library. Printing is the browser's print / "Save as PDF" of a separate printable page with print CSS (`@page` size A4, A5 or Letter). No inline invoice on store pages.
3. **Two layouts, picked by the site language** (filter `optikit_invoice_layout`):
   - Persian site → **Iran layout**: RTL, Jalali dates, Persian digits, amount in words in Persian, Iranian seller and buyer identifiers, signature boxes for seller and buyer (the seller box holds the stamp image when set), and a subtle line saying it is not an official Moadian e-invoice (setting, on by default).
   - Any other language → **Standard layout**: LTR (or RTL for other RTL languages), Gregorian dates, Latin digits, no Iran-only fields unless they are filled.
   The page is rendered in the site language (`switch_to_locale()`), so an admin with another admin language prints the same invoice as the customer.
4. **Numbering.**
   - A number is assigned when an order reaches Processing or Completed (any paid status of `wc_get_is_paid_statuses()`), or the first time the invoice of an already paid order is opened. The invoice date is the moment the number was assigned. Numbers are never reused (rows are never deleted while the module is installed).
   - Settings: prefix and start number; optional yearly reset by Jalali year (off by default; numbers then read `<prefix><Jalali year>-<n>`).
   - Assignment is atomic without DDL: `INSERT … SELECT` of the next number into a table with unique keys on `order_id` and on `(period, seq)`, retried on a duplicate key or deadlock. The prefix is stored with each number, so changing the prefix does not change issued invoices.
   - The table `{prefix}optikit_invoices` is created with `dbDelta` when the module is turned on and recreated on the fly when an insert fails because it is missing (restore, network activation, files replaced), the same pattern as the payment receipts table (ADR-0052).
5. **Access.** The printable page (`/?optikit-invoice=<order id>`) opens for: the logged-in owner of the order; for a guest order, a request with the order key (`hash_equals`); users who can `edit_shop_orders` with a valid nonce. Customers get an "Invoice" button for paid orders in My Account (orders list and view order) and on the thank-you page; admins a box on the order screen, an action in the orders list and a bulk action that prints several invoices in one document. The page sends `noindex` and no-cache headers.
6. **Buyer identity fields (optional, Iran only).** National code (10 digits, checksum), national ID of a legal entity (11 digits, checksum), economic code and registration number. Shown only on Persian sites and only while the billing country is Iran; classic and block checkout; option "required for companies" (national ID required when a company name is filled). Stored on the order as `_billing_optikit_*` meta (editable with the billing address on the order screen), included in the WordPress privacy exporter and eraser and WooCommerce's order anonymisation. Validators live in the shared `Optikit\I18n\Iran_Id`.
7. **Field-level languages in the Module API.** A settings field may declare `languages`; the Settings tab shows it only when the site language matches (or "Show all items" is on). Hidden fields keep their values. The Iranian seller and buyer settings use it.
8. **One-time import from the standalone plugin (temporary).** `Optikit\Invoices\Legacy_Import` copies the old table (`{prefix}optikit_wc_invoices`), the `_optikit_invoice_number` order meta, the prefix and start number and the old buyer meta keys, so the sequence continues. It runs from an admin notice button (WooCommerce orders screen, admins only, nonce, batched) and only while the old plugin is inactive. It is isolated in one class and one hook so that it can be removed on the owner's request.
9. **Off by default**, no behaviour change for existing sites. Uninstall (when data is not kept) drops the table, the import state and the buyer meta.

## Consequences

- Correct totals: lines show quantity, unit price, a discount column when a coupon applies and the line total after discount (quantity × unit price − discount = total); totals list the subtotal, shipping, each fee, tax per rate, the order total, and refunds with the net total.
- Customers' invoices cannot be opened by other customers; tests cover the access rules, numbering (including parallel assignment), totals, validators and the import.
- The review's larger plan (presets, packing slip, PDF in Pro, credit notes, Moadian) is not pursued unless the owner asks again.
- The import class and its notice are expected to be removed in a later release, once the owner's site has imported its numbers.

## Note (2027-01-01, R132)

The owner confirmed that the import has been done on his site. The temporary import of point 8 (`Optikit\Invoices\Legacy_Import`, its admin notice, `admin-post` handler, test and strings, and `Numbering::insert_existing()`) was removed in 1.18.0, as this ADR foresaw. The numbers it imported stay in `{prefix}optikit_invoices` (`source` = `legacy`); the module (version 1.0.1) deletes the leftover state option `optikit_invoices_legacy_import` on upgrade and on uninstall. The rest of this ADR is unchanged.
