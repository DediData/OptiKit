# Payment Gateways (Feature `payments`)

Online payments through Iranian gateways for WooCommerce today and, through the same layer, for any form later (ADR-0041, ADR-0042, ADR-0043). Free in the core.

## For site owners

0. Where it appears (ADR-0044, ADR-0046): only for stores that sell in rial or toman, i.e. WooCommerce active with the store currency `IRR`, `IRT`, `IRHR` or `IRHT` (WooCommerce → Settings → General → Currency), whatever the store country. Otherwise the Feature card, the Features tab entry and the menu are hidden and nothing of it runs. Without WooCommerce it appears only when another plugin registers itself as a consumer (below), or when "Show all items" (OptiKit → Tools) is on.
1. OptiKit → Features → turn on **Payment Gateways**. A new menu item **OptiKit → Payment Gateways** appears.
2. **Gateways** tab: turn a gateway on, fill in the details from your bank or payment facilitator, Save. Optional title and description shown at checkout. Zarinpal and Zibal have a test mode (sandbox / test merchant `zibal`, no real money). While test mode is on, every admin screen shows a warning; each payment remembers whether it was made in test mode (badge **Test** on the Transactions tab), is verified in the mode it was made in even if you switch test mode meanwhile, and a WooCommerce order paid in test mode is put **on hold** with a "TEST MODE: no money was received" note instead of becoming paid; payment form e-mails and receipts say "TEST" (ADR-0052). **Since 1.16.0 a gateway in test mode is offered only to administrators and shop managers** (`manage_options` / `manage_woocommerce`, on the WooCommerce checkout, classic and blocks, and on payment forms), so you can test on the live site while customers do not see it; the *Payment settings* card on the same tab has *Gateways in test mode are shown to: Administrators and shop managers / Everyone* (ADR-0054). Choose *Everyone* to get the behaviour of 1.15.0 back. Every settings change is logged (who, which fields, never values) in the payment log.
3. The store currency must be Iranian rial or toman (`IRR`, `IRT`, or the thousand units `IRHR`, `IRHT`); amounts are always sent to the gateways in rials.
4. **Transactions** tab: every payment attempt with its status, gateway, order link, amount, bank reference, and a log. A payment that came back from the gateway but stayed undecided (no answer, a timeout, a verification that died) is checked again automatically in the background (WP-Cron, every 5 minutes, up to 10 times in the first hour, with the first callback's values; ADR-0052); it can also be checked again by hand. Payments that never came back from the gateway are not verified in the background (the payer may still be on the payment page).
5. Maintenance (daily WP-Cron): unpaid payments (not started, abandoned, failed, cancelled) older than 90 days are deleted with their log lines (filter `optikit_payments_unpaid_retention_days`, 0 keeps them). Paid payments are accounting records and stay. Payment-form payer details (name, mobile, e-mail, description, page) of payments older than the *Erase payer details of payment form payments after (years)* setting (Gateways tab → Payment settings; default **11 years**, 0–30, 0 = keep; counted as 366 days per year) are erased; amount, status, date and bank reference stay (ADR-0054; Iran's Commercial Code art. 13 keeps books at least ten years from the end of each year).
6. **Secrets** (ADR-0054): merchant codes and passwords are stored encrypted with a key from your wp-config.php salts. If you change the salts, OptiKit can no longer read them: the gateway stops being offered and an admin notice asks you to type the secret again (or add `define( 'OPTIKIT_SECRETS_KEY', '…at least 16 characters…' );` to wp-config.php **before** saving the secrets, so the salts can be rotated freely). Any field can also be set in wp-config.php instead of the screen: `define( 'OPTIKIT_GATEWAY_<GATEWAY>_<FIELD>', '…' );`, for example `OPTIKIT_GATEWAY_MELLAT_PASSWORD` or `OPTIKIT_GATEWAY_ZARINPAL_MERCHANT_ID`; the field then shows the constant's name and cannot be changed on the screen. This protects the secrets in a database dump or backup; it does not protect them from code running on the site.
7. **Shared Mellat/Pasargad terminal:** when one terminal serves several sites, give each site a different *Order number prefix* (1–3 digits, not starting with 0) so their order numbers never collide. Empty (default) keeps the order numbers as before; a payment in progress keeps the number it was created with.

Who can use it (ADR-0052): site administrators (`manage_options`) manage gateways (`optikit_payments_manage`: merchant codes, terminals, service addresses); store managers (`manage_woocommerce`) and administrators see transactions and may check a payment again (`optikit_payments_view`).

| Gateway | Needs | Tested |
|---|---|---|
| Zarinpal | 36-character merchant code | Live (sandbox) |
| Zibal | merchant code | Live (test merchant) |
| Bank Mellat (Behpardakht) | terminal ID, user name, password; server IP registered with the bank (optional order number prefix) | **Live-tested** (verified by the owner with a real terminal on 2027-01-01) |
| Saman (SEP) | terminal ID; server IP registered with SEP | **Not live-tested** |
| Pasargad (PEP) | service address, terminal number, user name, password (optional order number prefix) | **Not live-tested** |

Make a small real payment first with Saman or Pasargad (not live-tested yet) and report any problem. The bank drivers were reviewed against the official documentation in 1.13.0 (ADR-0045): Mellat reverses a sale whose verify or settle fails and logs the meaning of its result codes (for example 421 = server IP not registered, 24 = wrong terminal/user/password, 62 = callback domain not registered); Saman keeps a payment pending when the bank says "verified before" without details; Pasargad keeps undecided sales pending and reverses a confirmed sale with a wrong amount.

Zibal's public test merchant (`zibal`) is a low-quality sandbox: for example its "failed" and "cancel" buttons both return status 3, so both show as cancelled. Known and accepted (owner, 2026-12-29); a real merchant reports them separately.

WooCommerce → Settings → Payments shows on/off toggles for the OptiKit methods, but they are ignored on purpose: a gateway is turned on or off only on the OptiKit page (owner decision, 2026-12-29).

Requirements and limits: the payer returns through the REST API (`/wp-json/optikit/v1/payments/callback/…`), which must be reachable for logged-out visitors (some security plugins block it). The callback route, the redirect page, the consumers and the background re-check work whenever the Feature is on, even if the store currency changes or a multi-currency plugin shows another currency (the scope reads the store's own `woocommerce_currency` option, not the filtered one; ADR-0052). Refunds are not sent to the gateways; refund by bank transfer (Refund Bank Details module). The WooCommerce → Payments screen lists the methods, but their settings are on the OptiKit page. Test mode on a live site: the payments are not real money; orders go on hold (above). Pasargad's service address must be on a PEP host (`pep.shaparak.ir`, `*.shaparak.ir`, `*.pep.co.ir`; filter `optikit_pasargad_hosts`), and changing it needs the password typed again (the password is sent there).

## How a payment works

```
consumer → Payments::create()            payment row (pending) → gateway request → row (redirected)
payer    → gateway (GET URL, or POST form page /?optikit_pay=<id>&key=<redirect key>; its own key, never the callback token)
gateway  → GET|POST /wp-json/optikit/v1/payments/callback/<id>/<token>   (public)
           token checked (keyed hash) → first callback's values kept → claim (redirected → verifying, once; a
           verification stuck for 2 minutes is released) → driver verify (server to server, stored values, in the
           test/live mode stored on the payment) → amount check → atomic receipt claim (receipts table, one
           payment per gateway + bank reference) → paid | failed | cancelled (or back to redirected if no answer,
           and a background re-check is scheduled) → consumer on_paid / on_failed → 302 to the consumer's return URL
```

Statuses: `pending`, `redirected` (waiting for payment), `verifying`, `paid`, `failed`, `cancelled`. Actions `optikit_payment_paid` and `optikit_payment_failed` receive the `Payment`. `Payment::is_test()` says whether it was made in test mode: a consumer must never deliver goods for a test payment (WooCommerce: on hold; forms: "TEST" in e-mails and on the receipt). Action `optikit_payments_cleanup` (daily) lets consumers erase their own old data.

## Consumer API (for developers; used by Payment Forms, docs/PAYMENT_FORMS.md)

First make the Feature appear without WooCommerce (ADR-0044): when your plugin file loads (before `plugins_loaded`), register as a consumer and say which currency you charge in, so the scope (rial/toman; the country does not matter, ADR-0046) matches:

```php
add_filter( 'optikit_feature_consumers', function ( array $list, string $feature ) {
	return 'payments' === $feature ? array_merge( $list, array( 'my-form' ) ) : $list;
}, 10, 2 );
add_filter( 'optikit_scope_context', function ( array $context ) {
	$context['currencies'][] = 'IRT';   // the currency your form charges in
	return $context;
} );
```

Then register the runtime callbacks:

```php
add_action( 'optikit_payments_ready', function ( \Optikit\Payments\Payments $payments ) {
	$payments->register_consumer( 'my-form', array(
		'label'      => __( 'My form entry', 'my-plugin' ),
		'return_url' => function ( \Optikit\Payments\Payment $payment, string $outcome ) { // paid|failed|cancelled|pending
			return add_query_arg( 'result', $outcome, home_url( '/thanks/' ) );
		},
		'on_paid'    => function ( \Optikit\Payments\Payment $payment ) { /* mark entry $payment->consumer_ref() paid */ },
		'on_failed'  => function ( \Optikit\Payments\Payment $payment ) { /* … */ },
		'edit_url'   => function ( \Optikit\Payments\Payment $payment ) { return admin_url( '…' ); }, // optional
		'details'    => function ( \Optikit\Payments\Payment $payment ) { // optional: shown in the Transactions row details (plain text)
			return array( array( 'label' => 'Name', 'value' => $payment->meta()['my_form']['name'] ?? '' ) );
		},
		'sources'    => function () { return array( '42' => 'Donation form' ); }, // optional: consumer_ref => label for the Source filter
	) );
} );

// When the visitor submits the form:
$payments = optikit_payments(); // null while the feature is off
$result   = $payments ? $payments->create( array(
	'gateway'      => 'zarinpal',                 // one of $payments->enabled_gateways()
	'consumer'     => 'my-form',
	'consumer_ref' => (string) $entry_id,         // ≤ 64 characters
	'amount'       => 150000,
	'currency'     => 'IRT',                      // IRR | IRT | IRHR | IRHT
	'description'  => 'Entry #42',
	'mobile'       => '09121234567',              // optional, any Iranian format
	'email'        => 'payer@example.com',        // optional
	'meta'         => array( 'my_form' => array( 'name' => 'Ali' ) ), // optional, stored with the payment (keys redirect/callback reserved)
) ) : null;
if ( is_array( $result ) ) { wp_redirect( $result['redirect'] ); exit; } // WP_Error otherwise: show its message
```

`$payments->consumers()` lists the registered consumers. The Transactions screen accepts `?for=<consumer>` or `?for=<consumer>:<ref>` and REST `transactions?consumer=…&ref=…`.

Rules for consumers: re-check your own amount in `on_paid` (the layer already checks the gateway's amount against the stored one); `on_paid`/`on_failed` run once per payment; never mark something paid from your own return page, only from `on_paid`.

## Adding a gateway (driver)

Extend `Optikit\Payments\Gateway` (`id`, `label`, `description`, `fields`, `request`, `verify`, `endpoints`, optional `live_tested`, `min_amount`, and for a gateway with a test mode `is_test( $settings )` and `settings_for_mode( $settings, $test )`; a field may declare `hosts` (allowed hosts of a URL) and `protects` (secrets that must be typed again when it changes)), use `Payments\Http::json()` / `::soap()`, and add it with the `optikit_payment_gateways` filter (Pro drivers live in the add-on, ADR-0043). `verify()` must use stored values (`$payment->authority()`, `gateway_order()`, `amount()`), treat callback values as hints, return `unknown` when the gateway did not answer, and return the confirmed amount when the gateway gives one. Fields of type `secret` are encrypted at rest and every non-checkbox field can be set by a constant `OPTIKIT_GATEWAY_<ID>_<FIELD>` (ADR-0054); read settings only through `Gateway_Settings::get()`. `Payments::available_gateways()` lists the gateways a consumer may offer to the current user (enabled, configured, and not in test mode unless `Payments::offered()` allows it; filter `optikit_payments_test_gateway_visible( $visible, $gateway_id )`); `Payments::create()` refuses any other. Add an ADR row (ADR-0042 style), a PHPUnit test with documented responses and the readme "External services" entry.

## Data

- `{prefix}optikit_payments`, `{prefix}optikit_payment_logs` (schema 1), `{prefix}optikit_payment_receipts` (schema 2, 1.15.0: primary key = SHA-256 of gateway + bank reference, the atomic "one receipt pays one payment" claim; filled from earlier paid payments by the migration; ADR-0052), payment meta keys owned by the layer (`redirect`, `redirect_hash`, `callback`, `callbacks`, `test`, `rechecks`), WP-Cron events `optikit_payments_recheck` (single, on demand) and `optikit_payments_maintenance` (daily; cleared when the Feature is turned off), option `optikit_payments_gateways` (not autoloaded; secrets encrypted since schema 3, 1.16.0, ADR-0054), option `optikit_payments_options` (autoloaded: `test_visibility` `admins`|`everyone`, `payer_retention_years` 0–30, default 11), order meta `_optikit_payment_id` (WooCommerce, CRUD). Removed on uninstall unless "Keep data" is on; order meta and order notes stay with the orders.
- REST routes (docs in `src/Payments/Rest.php`): `payments/callback/{payment}/{key}` (public), `payments/gateways`, `payments/gateways/{id}`, `payments/options` (POST, `optikit_payments_manage`), `payments/transactions`, `payments/transactions/{id}`, `payments/transactions/{id}/check`, `payments/screens/{screen}`.
