# Payment Gateways (Feature `payments`)

Online payments through Iranian gateways for WooCommerce today and, through the same layer, for any form later (ADR-0041, ADR-0042, ADR-0043). Free in the core.

## For site owners

0. Where it appears (ADR-0044, ADR-0046): only for stores that sell in rial or toman, i.e. WooCommerce active with the store currency `IRR`, `IRT`, `IRHR` or `IRHT` (WooCommerce → Settings → General → Currency), whatever the store country. Otherwise the Feature card, the Features tab entry and the menu are hidden and nothing of it runs. Without WooCommerce it appears only when another plugin registers itself as a consumer (below), or when "Show all items" (OptiKit → Tools) is on.
1. OptiKit → Features → turn on **Payment Gateways**. A new menu item **OptiKit → Payment Gateways** appears.
2. **Gateways** tab: turn a gateway on, fill in the details from your bank or payment facilitator, Save. Optional title and description shown at checkout. Zarinpal and Zibal have a test mode (sandbox / test merchant `zibal`, no real money).
3. The store currency must be Iranian rial or toman (`IRR`, `IRT`, or the thousand units `IRHR`, `IRHT`); amounts are always sent to the gateways in rials.
4. **Transactions** tab: every payment attempt with its status, gateway, order link, amount, bank reference, and a log. A payment left "Waiting for payment" after a timeout can be checked again with the gateway.

Who can use it: users with `manage_woocommerce` or `manage_options` (capabilities `optikit_payments_manage` for gateways, `optikit_payments_view` for transactions).

| Gateway | Needs | Tested |
|---|---|---|
| Zarinpal | 36-character merchant code | Live (sandbox) |
| Zibal | merchant code | Live (test merchant) |
| Bank Mellat (Behpardakht) | terminal ID, user name, password; server IP registered with the bank | **Not live-tested** (automated tests with documented responses) |
| Saman (SEP) | terminal ID; server IP registered with SEP | **Not live-tested** |
| Pasargad (PEP) | service address, terminal number, user name, password | **Not live-tested** |

Make a small real payment first with a bank gateway and report any problem. The bank drivers were reviewed against the official documentation in 1.13.0 (ADR-0045): Mellat reverses a sale whose verify or settle fails and logs the meaning of its result codes (for example 421 = server IP not registered, 24 = wrong terminal/user/password, 62 = callback domain not registered); Saman keeps a payment pending when the bank says "verified before" without details; Pasargad keeps undecided sales pending and reverses a confirmed sale with a wrong amount.

Zibal's public test merchant (`zibal`) is a low-quality sandbox: for example its "failed" and "cancel" buttons both return status 3, so both show as cancelled. Known and accepted (owner, 2026-12-29); a real merchant reports them separately.

WooCommerce → Settings → Payments shows on/off toggles for the OptiKit methods, but they are ignored on purpose: a gateway is turned on or off only on the OptiKit page (owner decision, 2026-12-29).

Requirements and limits: the payer returns through the REST API (`/wp-json/optikit/v1/payments/callback/…`), which must be reachable for logged-out visitors (some security plugins block it). Refunds are not sent to the gateways; refund by bank transfer (Refund Bank Details module). The WooCommerce → Payments screen lists the methods, but their settings are on the OptiKit page.

## How a payment works

```
consumer → Payments::create()            payment row (pending) → gateway request → row (redirected)
payer    → gateway (GET URL, or POST form page /?optikit_pay=<id>&key=<token>)
gateway  → GET|POST /wp-json/optikit/v1/payments/callback/<id>/<token>   (public)
           token checked (keyed hash) → claim (redirected → verifying, once) → driver verify (server to server,
           stored values) → amount + receipt checks → paid | failed | cancelled (or back to redirected if no answer)
           → consumer on_paid / on_failed → 302 to the consumer's return URL
```

Statuses: `pending`, `redirected` (waiting for payment), `verifying`, `paid`, `failed`, `cancelled`. Actions `optikit_payment_paid` and `optikit_payment_failed` receive the `Payment`.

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

Extend `Optikit\Payments\Gateway` (`id`, `label`, `description`, `fields`, `request`, `verify`, `endpoints`, optional `live_tested`, `min_amount`), use `Payments\Http::json()` / `::soap()`, and add it with the `optikit_payment_gateways` filter (Pro drivers live in the add-on, ADR-0043). `verify()` must use stored values (`$payment->authority()`, `gateway_order()`, `amount()`), treat callback values as hints, return `unknown` when the gateway did not answer, and return the confirmed amount when the gateway gives one. Add an ADR row (ADR-0042 style), a PHPUnit test with documented responses and the readme "External services" entry.

## Data

- `{prefix}optikit_payments`, `{prefix}optikit_payment_logs` (schema 1), option `optikit_payments_gateways` (not autoloaded; secrets), order meta `_optikit_payment_id` (WooCommerce, CRUD). Removed on uninstall unless "Keep data" is on; order meta and order notes stay with the orders.
- REST routes (docs in `src/Payments/Rest.php`): `payments/callback/{payment}/{key}` (public), `payments/gateways`, `payments/gateways/{id}`, `payments/transactions`, `payments/transactions/{id}`, `payments/transactions/{id}/check`, `payments/screens/{screen}`.
