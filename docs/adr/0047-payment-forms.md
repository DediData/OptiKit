# ADR-0047: Payment Forms, the first consumer of the payment layer besides WooCommerce

- Status: Accepted
- Date: 2026-12-29
- Requirements: R100, R101, R102
- Builds on: ADR-0033/0040 (Feature layer), ADR-0041 (payment layer and consumer API), ADR-0043 (free and Pro gateways), ADR-0044/0046 (scopes; Payment Gateways scoped by currency only)

## Context

Owner request (2026-12-29 16:10, translated): a **free** online payment form, where the visitor enters their details and an amount of their own and pays through the core gateways, without WooCommerce; and, in **OptiKit Pro**, order forms with custom fields, option prices and a calculated total, paid the same way. ADR-0041 already defined a consumer API ("forms will use it"); nothing used it except WooCommerce.

## Decision

1. **A Feature, not a module** (ADR-0033): `payment-forms` has its own page *OptiKit › Payment Forms* (screens *Forms* and *Add or edit a form*, lazy tabs, real links), its own capability `optikit_payment_forms_manage` (granted to `manage_options`), REST `optikit/v1/payment-forms/…`, its own table `{prefix}optikit_payment_forms` (schema version 1: id, title, status, settings JSON, created/updated) and the option `optikit_payment_forms_currencies`; both are removed on uninstall (not when the Feature is turned off).
2. **A form** has a title, intro text, active flag, currency (`IRT` default, or `IRR`), an amount mode — `fixed`, `free` (payer types it, optional min/max) or `presets` (up to 8 buttons, optionally "another amount" within min/max) —, four payer fields (full name, mobile, e-mail, description; each hidden/optional/required), the gateways it offers (none ticked = every enabled gateway), button text, success/failure messages and two e-mails (to the admin, optional receipt to the payer).
3. **Consumer of the payment layer** with id `payment-forms`, `consumer_ref` = form id. The payer's details and the page are stored with the payment (`meta.payment_form`; `Payments::create()` accepts `meta`, keys `redirect`/`callback` reserved). The consumer API grows two optional callbacks, used by the Transactions screen: `details( Payment )` (label/value pairs shown in a row's details) and `sources()` (consumer_ref ⇒ label, one entry per form in the new *Source* filter; REST `transactions?consumer=…&ref=…`). `Payments::consumers()` lists the registered consumers. Pro registers its own consumer id the same way.
4. **The server decides the amount.** A fixed form ignores any submitted amount; a free amount must be a whole number within min/max (Persian/Arabic digits and thousands separators accepted); a preset must be one of the presets unless "another amount" is on. The gateway must be one the form offers. The payment layer then verifies the gateway's amount against the stored one (ADR-0041), refuses a reused bank reference and verifies once.
5. **Cache-safe anti-spam without a nonce**: the form HTML holds nothing user-specific; when the visitor starts filling it in, the script fetches a signed token (`GET payment-forms/token`, HMAC of the time with the `nonce` salt, accepted 2 s – 12 h after issue); a honeypot field; and a rate limit of 10 payment starts per IP address per 10 minutes (`REMOTE_ADDR`; filters `optikit_payment_forms_rate_limit`, `optikit_payment_forms_client_ip`). Errors return per field.
6. **Receipt**: after the gateway the payer returns to the page the form was on with `?optikit_receipt=<public id>&optikit_key=<24-hex HMAC>`; only that pair shows the receipt (status, amount, tracking code, payment number, method, date), only on a form of the same id, and the page is sent with no-cache headers (`DONOTCACHEPAGE`). E-mails are sent from `on_paid`, so a double callback sends nothing twice.
7. **Block and shortcode**: block `optikit/payment-form` (server-rendered, form chosen in the sidebar) and `[optikit_payment_form id="N"]`. An inactive or missing form prints nothing for visitors and a short note for managers.
8. **Scope** (ADR-0044/0046): Payment Forms declares `currencies: IRR, IRT, IRHR, IRHT`. Two additions make it work without WooCommerce:
   - `Core\Scope`: without WooCommerce, the currencies of the site language's region count as context (`REGION_CURRENCIES`: `IR` ⇒ `IRR`, `IRT`), so a Persian (fa_IR) site sees Payment Forms; an English site does not (only with "Show all items").
   - Feature metadata `setup` (new key, docs/FEATURE_API.md): a callable run early on every request while the Feature is enabled, before Features boot. Payment Forms uses it to register itself as a consumer of `payments` (so Payment Gateways appears and boots without WooCommerce) and to add the currencies its forms use (option `optikit_payment_forms_currencies`) to `optikit_scope_context`. Consequence: once a site has enabled Payment Forms and saved toman/rial forms, those forms keep working if the site language changes to English, and Payment Gateways stays available for them. A fresh English site never sees either.
9. **Free vs Pro**: this simple form (fixed/free/preset amount, four fixed fields) is free. Order forms (custom fields, option prices, calculated totals, order list/statuses) are OptiKit Pro, built later on the same consumer API with their own consumer id (Pro ADR "Order Forms").

## Consequences

- Payment Gateways no longer needs WooCommerce when Payment Forms is on; its screen text mentions payment forms.
- The Transactions screen gains a *Source* filter and payer details for any consumer that provides them.
- The receipt link is a bearer link: anyone with it sees that receipt (no personal details beyond amount, tracking code and payment method; the payer's name, mobile and e-mail are not shown).
- The rate limit counts by `REMOTE_ADDR`; sites behind a proxy/CDN should set the IP with `optikit_payment_forms_client_ip`.
- Block editor strings are translated by WordPress.org language packs (the bundled fa_IR file covers the PHP strings, including the form, receipt, e-mails and admin screens).
- Open question for the owner: should a saved form's currency keep Payment Forms/Payment Gateways available on a site whose language is later switched to English (current behaviour, §8), or should they hide there too unless "Show all items" is on?

## Note (2026-12-30): open question answered

The owner answered the open question above: **yes**. Once a site has saved toman/rial payment forms, those forms and Payment Gateways stay available even if the site language is later switched to English; the behaviour of §8 is kept as it is (R125). No code change. This note records the answer; the decision text above is unchanged.
