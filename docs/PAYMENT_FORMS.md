# Payment Forms (Feature `payment-forms`, since 1.14.0)

Simple online payment forms paid through the Payment Gateways feature, without WooCommerce. Decision record: ADR-0047. Requirements: R100–R102. Payment layer: docs/PAYMENTS.md.

## For site owners

1. *OptiKit › Features*: turn on **Payment Forms**, then **Payment Gateways** (it appears once Payment Forms is on). Both are shown on Persian sites (or with WooCommerce in rial/toman, or with "Show all items").
2. *OptiKit › Payment Gateways*: enable and configure at least one gateway (Zarinpal and Zibal have a test mode; while it is on, only administrators and shop managers see that gateway on the form unless you choose *Everyone*).
3. *OptiKit › Payment Forms › Add or edit a form*: title, currency (toman or rial), amount (fixed / payer enters it with optional min-max / preset buttons with optional "another amount"), which payer fields to show (full name, mobile, e-mail, description: hidden, optional or required), gateways, button text, messages, e-mails.
4. Put the form on a page with the **Payment Form** block or the shortcode shown in the list, e.g. `[optikit_payment_form id="3"]`.
5. Payments appear in *Payment Gateways › Transactions*; the *Payments* link of a form opens them filtered by that form (filter *Source*), and each row's *Details* shows the payer.

Visitors see nothing from an inactive or deleted form; site managers see a short note instead.

## How a payment works

1. The page holds the form HTML only (no nonce, so page caches are fine). When the visitor starts filling it in, the script fetches a signed token for that form: `GET /wp-json/optikit/v1/payment-forms/token?form={id}` (`<time>.<form>.<random>.<hmac>`).
2. Submit: `POST /wp-json/optikit/v1/payment-forms/submit/{id}` with `token`, `amount`, `name`, `mobile`, `email`, `note`, `gateway`, `website` (honeypot, must be empty), `page`. Refused: missing/forged token, a token of another form, a token already used to start a payment (single use), token younger than 2 s or older than 12 h, filled honeypot (400 `optikit_form_token`); invalid fields (400 `optikit_form_invalid`, `data.fields` = errors per field); a refusal by a CAPTCHA plugin through `optikit_payment_forms_verify_submission` (400, its own error); over 10 starts per IP (IPv6: per /64 network) per 10 minutes, or over 30 starts per form per minute from all visitors (429 `optikit_form_rate`). ADR-0052.
3. The server decides the amount (fixed amount, presets, min/max; Persian digits and separators accepted), creates the payment (consumer `payment-forms`, ref = form id, payer details in the payment's meta) and answers `{ redirect }`; the browser goes to the gateway. The gateway gets the form title as the description; the payer's name is added only with the filter `optikit_payment_forms_description_with_name` (default off since 1.15.0, ADR-0052).
4. The gateway calls back the payment layer, which verifies once (stored amount and authority; reused bank reference refused), runs `on_paid` (admin e-mail, optional payer receipt e-mail) and sends the payer back to the form's page with `?optikit_receipt=<public id>&optikit_key=<key>`.
5. That page shows the receipt in place of the form (paid / not confirmed yet / cancelled / failed; amount, tracking code, payment number, method, date) and is sent with no-cache headers. A wrong key or a receipt of another form shows the normal form.

## Developer notes

- Classes: `Optikit\Payment_Forms\{Forms, Consumer, Front, Admin, Rest}`; Feature class `Optikit\Features\Payment_Forms` (`features/payment-forms/`).
- Filters: `optikit_payment_forms_rate_limit` (int, default 10 per IP or IPv6 /64 per 10 minutes), `optikit_payment_forms_form_rate_limit` (int, default 30 per form per minute), `optikit_payment_forms_client_ip` (string, default `REMOTE_ADDR`; **set it behind a proxy/CDN**, otherwise every visitor shares the proxy's address), `optikit_payment_forms_verify_submission` (true or WP_Error; for a CAPTCHA plugin), `optikit_payment_forms_description_with_name` (bool, default false), `optikit_payment_forms_payer_retention_days` (int; erase payer details of older payments in the daily maintenance, 0 = keep). **Its default changed in 1.16.0** from 0 (keep) to the *Erase payer details of payment form payments after (years)* setting on Payment Gateways → Gateways, in days (default 11 years × 366 = 4026 days; ADR-0054); the filter still decides last, so `add_filter( 'optikit_payment_forms_payer_retention_days', '__return_zero' );` keeps the details forever.
- Privacy (ADR-0052): WordPress's *Export/Erase Personal Data* tools find form payments by the payer's e-mail (`Optikit\Payment_Forms\Privacy`); erasing removes name, mobile, e-mail, description and page from the payment (the name also from its description) and keeps amount, status, date and bank reference as accounting records. A suggested privacy-policy paragraph is added under *Settings › Privacy*; since 1.16.0 it states the retention period ("…erased from them 11 years after the payment", or that they are kept when the setting is 0).
- Gateways in test mode (ADR-0054): a form offers them only to administrators and shop managers unless *Gateways in test mode are shown to* is *Everyone*. Such a user sees a "Test mode" note above the form; the form then carries a `wp_rest` nonce (`data-nonce`) and is posted with the cookie and `X-WP-Nonce` so the server knows the tester. Visitors' markup is unchanged (cache-safe) and their submissions stay cookie-less; a posted gateway the user may not see is refused.
- Limits: anti-spam is a signed single-use token, a honeypot and rate limits (no CAPTCHA unless a plugin hooks the filter); the rate limit counters are transients (not atomic under heavy parallel load).
- Admin REST (capability `optikit_payment_forms_manage`): `GET|POST payment-forms/forms`, `GET|PUT|DELETE payment-forms/forms/{id}`.
- Amounts are stored in the form's currency (toman or rial); the payment layer converts to rials for the gateway.
- Data: table `{prefix}optikit_payment_forms`, option `optikit_payment_forms_currencies` (currencies of saved forms, part of the scope context, ADR-0047 §8). Payments live in the payment layer's tables. Removed on uninstall (unless "Keep data" is on), kept when the Feature is turned off.
- OptiKit Pro order forms will register their own consumer id on the same API (ADR-0047 §9).

## Tests

`tests/PaymentFormsTest.php`: amount parsing (Persian digits, separators), fixed amount ignores the submitted one, min/max, presets only, offered gateway, token age, signature and form binding. `tests/unit/PaymentGuardsTest.php`: IPv6 /64 rate-limit key. `tests/PaymentsTest.php`: privacy export and erase.
