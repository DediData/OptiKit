# ADR-0037: Refund Bank Details: what is collected, where it is stored, who sees it, when it is erased

- Status: Superseded by [ADR-0039](0039-refund-bank-details-on-the-account-and-refund-records.md) (storage, editing, retention); fields and validation still apply
- Date: 2026-12-28

## Context

Iranian shops often refund by bank transfer, so they ask customers at checkout for a Sheba (IBAN) number or a Shetab card number and the account holder's name. The owner's old plugin (woo-iran-shetab-card-field) stored the card number with translated meta keys (lost when the language changed), wrote post meta (nothing saved with HPOS), skipped validation when its own nonce went stale on cached checkout pages, did not exist on the block checkout, and sent the full card number in every e-mail with no export, erasure or retention (study of 2026-12-27). R87 asks for a rebuild.

## Decision

1. **Fields.** Account holder name and Sheba are on by default; the card number is available but **off by default**: a card number (PAN) is payment-card data and a riskier thing to keep than a Sheba, which is meant to be shared for transfers. Each field is Required, Optional or Off. At least the Sheba or the card number must be collected.
2. **Validation** (`Optikit\I18n\Iran_Bank`, shared for later store modules): Persian/Arabic digits become Latin; spaces, dashes, dots, underscores, bidi marks and ZWNJ are removed; Sheba = `IR` + 24 digits (24 digits alone get `IR`), ISO 7064 mod-97 = 1; card = 16 digits, Luhn; holder = 2–100 letters/marks with spaces, ZWNJ, `.`, `'`, `-`. The same rules run on the classic checkout, the block checkout, the admin order screen and My Account.
3. **Storage.** Order meta `_optikit_refund_holder`, `_optikit_refund_sheba`, `_optikit_refund_card` (stable, language-independent, protected keys) through the WooCommerce CRUD, so HPOS and legacy storage both work. Nothing is stored on the customer or user.
4. **Checkouts.** Block checkout: WooCommerce Additional Checkout Fields API (location `order`, WooCommerce ≥ 8.9), with our sanitize/validate callbacks; at order placement (`woocommerce_store_api_checkout_update_order_from_request`) the value is copied into our meta and WooCommerce's own copies (`_wc_other/optikit/refund-*` on the order and in the customer session) are removed, so the value is not shown unmasked by WooCommerce's generic field display. Classic checkout: fields in the billing group (shown even when order notes are disabled), WooCommerce's own required check, `woocommerce_after_checkout_validation` for the format, `woocommerce_checkout_create_order` to save. No nonce of our own: WooCommerce's checkout request is the boundary, and an own nonce on a cached checkout page would go stale (the old plugin's bug).
5. **Display.** Customers (thank-you page, My Account order view) and every e-mail (customer and admin) see masked values: all digits but the last 4 hidden (`IR•• •••• … ••12 34`, `•••• •••• •••• 1234`); e-mails can hide the block entirely. The full values appear only on the admin order screen and only for users with `manage_woocommerce`, who can also correct them there. Users who can edit orders without `manage_woocommerce` see masked values.
6. **Privacy.** Personal data exporter (full values: the data subject gets their own data) and eraser (always removes the bank details; they exist only to pay refunds) per e-mail address, 10 orders per page; WooCommerce's order anonymisation (`woocommerce_privacy_remove_order_personal_data`) removes them too; suggested privacy-policy text.
7. **Retention.** Setting "Erase automatically": Never, When the order is refunded (status Refunded), or N days after the order is finished (default **90**; Completed, Refunded or Cancelled and not modified for N days). A daily WP-Cron event erases up to 10 batches of 50 orders per run (a further run is scheduled while more are left); it is scheduled only while the module is on and the mode is "days", and removed when the module is turned off.
8. **My Account editing** (off by default): customers can add or correct the details of their own orders (except refunded ones) on the order view page; this form has a nonce (logged-in, uncached page) and an order note records that the customer changed them (without the values).
9. **Uninstall** (data not kept): the three meta keys are deleted from both order storages and the cron event removed.

## Consequences

- No full card or Sheba number in e-mails, on customer pages or in WooCommerce's generic field displays.
- The block checkout cannot render a heading for our fields; they appear in WooCommerce's "Additional order information" area with their own labels.
- Draft orders of an abandoned block checkout may keep WooCommerce's copy until WooCommerce deletes the draft (WooCommerce cleans drafts daily); documented in SECURITY.md.
