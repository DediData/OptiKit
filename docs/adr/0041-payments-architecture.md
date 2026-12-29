# ADR-0041: Payment layer architecture (Payment Gateways feature)

- Status: Accepted
- Date: 2026-12-29

## Context

The owner wants online payment gateways (R90): first for WooCommerce, later for order forms (Pro) and "connect any form to a gateway". Existing Iranian gateway plugins are often buggy (the owner's own bank-mellat 2.0.2 had an unauthenticated data export and a fatal error on the payment page, see the 1.8.0 study). The layer must be generic, secure and independent of WooCommerce.

## Decision

1. **Layers.** `Optikit\Payments\Payments` (service `payments`; public accessor `optikit_payments()` returns it only while the feature is on) owns gateways, consumers and the flow. `Gateway` drivers know one gateway's API and nothing else. Consumers (WooCommerce now; forms later) register with `register_consumer( id, { label, return_url, on_paid, on_failed, edit_url } )`. WooCommerce is one consumer (`Payments\WooCommerce\Integration`), loaded only when WooCommerce is active.
2. **Records.** Table `{prefix}optikit_payments` (public id, gateway, consumer + consumer reference, amount in **rials**, the consumer's currency code, status, keyed hash of the state token, gateway token, the order number sent to the gateway, bank reference, masked card, error code, JSON meta, dates) and `{prefix}optikit_payment_logs` (per payment: level, event, message, context without secrets). Schema version 1, created by `dbDelta` in the feature's `migrate()`, dropped on uninstall.
3. **Flow.** `create()` validates gateway (on and configured), consumer and amount (`IRR`, `IRT` ×10, `IRHR` ×1000, `IRHT` ×10000 → whole rials ≥ the gateway minimum), stores the payment (`pending`), asks the gateway for a token and stores it (`redirected`), and returns the URL to send the payer to: the gateway URL for GET gateways, or `/?optikit_pay=<id>&key=<token>` (an auto-submitting POST form page, with a visible button) for form gateways (Mellat, Saman). The callback is the public REST route `optikit/v1/payments/callback/<public id>/<state token>` (GET and POST); it answers 302 to the consumer's return URL.
4. **Security rules.**
   - The state token (128 bits, random) is never stored in clear: only `hash_hmac( sha256, token, wp_salt( 'auth' ) )`, compared with `hash_equals`. Wrong token = 404 and nothing happens.
   - Callback values are never trusted: drivers verify server to server with the **stored** token/order number and amount; callback values are only hints that must match what is stored (a mismatch changes nothing). Only the payer's own "cancelled/failed" can end a payment without a verify call, which can only hurt the payer and is reversed by the bank.
   - **Verify once:** a conditional `UPDATE … SET status='verifying' WHERE id=? AND status='redirected'` is the lock; a second or concurrent callback (double callback, replay, reload) gets the stored result without calling the gateway or notifying the consumer again. No answer from the gateway → back to `redirected` (can be retried by the next callback or by "Check again" on the Transactions screen, which also releases a `verifying` older than 2 minutes).
   - Amount returned by the gateway must equal the stored amount (`amount_mismatch` → failed, Saman also reverses); the consumer re-checks its own total (WooCommerce: order total in rials, otherwise on-hold with a note); a bank reference already used by another paid payment of the same gateway is refused (`reference_reused`, SEP double-spending rule).
   - Secrets (merchant codes, passwords) live in the non-autoloaded option `optikit_payments_gateways`, never in `optikit_settings`, never in exports, logs or REST answers (only "set" + a mask); an empty secret field keeps the stored value.
   - Outgoing calls: `wp_remote_post`, 20 s timeout (filter, 5–60), `sslverify` on, no redirects; XML parsed with `LIBXML_NONET` and DOCTYPE refused.
   - Capabilities `optikit_payments_view` (transactions) and `optikit_payments_manage` (gateways, check again), granted to `manage_woocommerce` or `manage_options` (ADR-0040).
5. **WooCommerce.** Each enabled, configured gateway becomes a payment method `optikit_<gateway>` (classic checkout through `woocommerce_payment_gateways` with one `WC_Payment_Gateway` object per gateway; block checkout through `AbstractPaymentMethodType` and one shared script), available only when the store currency is IRR/IRT/IRHR/IRHT. Orders are changed only through the CRUD API (HPOS-safe): `payment_complete( reference )` with a note (amount, reference, masked card, payment id), a note on cancel, status `failed` on a failed verify, a note asking for a manual refund when a second attempt is paid for an already paid order. The payer returns to the order-received page, or to the order-pay page with a fixed notice (`?optikit_payment=cancelled|failed`). Settings live on OptiKit → Payment Gateways; WooCommerce's own settings page of the method only links there. Refunds through the gateways are not supported (their refund APIs need separate access tokens or contracts); refunds are made by bank transfer (Refund Bank Details module).
6. **External requests.** The only external requests are the calls to the gateway a store owner turned on and configured, during a checkout or a "Check again". This is the second exception to "no external HTTP requests" (after the font library, ADR-0034), disclosed in readme.txt "External services".

## Consequences

- Forms (Pro) and other consumers reuse create/return/on_paid without touching drivers.
- The REST callback depends on the REST API being reachable for logged-out visitors; a plugin that blocks the REST API for guests breaks the return from the bank (documented in docs/PAYMENTS.md).
