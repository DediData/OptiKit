<?php
/**
 * Data of the Payment Gateways screens (structured data, no markup; ADR-0007).
 *
 * @package Optikit
 */

namespace Optikit\Payments\Admin;

use Optikit\Payments\Options;
use Optikit\Payments\Payment;
use Optikit\Payments\Secrets;
use Optikit\Payments\Payments;
use Optikit\Payments\Rest;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gateways and Transactions tabs.
 */
final class Screens {

	/**
	 * Payment layer.
	 *
	 * @var Payments
	 */
	private $payments;

	/**
	 * Creates the screens.
	 *
	 * @param Payments $payments Payment layer.
	 */
	public function __construct( Payments $payments ) {
		$this->payments = $payments;
	}

	/**
	 * Gateways tab.
	 *
	 * @return array<string, mixed>
	 */
	public function gateways(): array {
		$rest     = new Rest( $this->payments );
		$woo      = class_exists( 'WooCommerce' );
		$currency = $woo && function_exists( 'get_woocommerce_currency' ) ? (string) get_woocommerce_currency() : '';
		$others   = array_values( array_diff( optikit()->features()->consumers( 'payments' ), array( 'woocommerce' ) ) );
		return array(
			'gateways'   => $rest->list_gateways(),
			'woo'        => $woo,
			'others'     => array() !== $others,
			'currency'   => $currency,
			'currencyOk' => '' === $currency || isset( Payments::CURRENCIES[ strtoupper( $currency ) ] ),
			'options'    => Options::all(),
			'maxYears'   => Options::MAX_RETENTION_YEARS,
			'encryption' => Secrets::method(),
			'ownKey'     => Secrets::own_key(),
			'i18n'       => array(
				'intro'         => __( 'Turn on a gateway, fill in the details your bank or payment facilitator gave you, and save. Enabled gateways appear as payment methods at checkout and on payment forms.', 'optikit' ),
				'noWoo'         => __( 'WooCommerce is not active: the gateways are saved but no checkout uses them yet.', 'optikit' ),
				/* translators: %s: currency code. */
				'badCurrency'   => __( 'The store currency (%s) is not Iranian rial or toman: the gateways are hidden at checkout.', 'optikit' ),
				/* translators: %s: gateway name. */
				'enable'        => __( 'Turn %s on or off', 'optikit' ),
				'on'            => __( 'On', 'optikit' ),
				'off'           => __( 'Off', 'optikit' ),
				'configured'    => __( 'Ready', 'optikit' ),
				'notConfigured' => __( 'Not configured', 'optikit' ),
				'notLive'       => __( 'Not live-tested', 'optikit' ),
				'notLiveHelp'   => __( 'Built from the official documentation and covered by automated tests, but not yet tried with a real terminal. Make a small test payment first.', 'optikit' ),
				'title'         => __( 'Title at checkout', 'optikit' ),
				'checkout'      => __( 'Description at checkout', 'optikit' ),
				'save'          => __( 'Save', 'optikit' ),
				'saved'         => __( 'Saved.', 'optikit' ),
				'secretSet'     => __( 'Saved. Leave empty to keep it.', 'optikit' ),
				'clear'         => __( 'Remove saved value', 'optikit' ),
				'required'      => __( 'Required', 'optikit' ),
				'endpoints'     => __( 'Connects to', 'optikit' ),
				'test'          => __( 'Test mode', 'optikit' ),
				'locked'        => __( 'Set in wp-config.php', 'optikit' ),
				/* translators: %s: PHP constant name, e.g. OPTIKIT_GATEWAY_MELLAT_PASSWORD. */
				'lockedHelp'    => __( 'This value comes from the constant %s in wp-config.php and cannot be changed here.', 'optikit' ),
				'unreadable'    => __( 'The saved value can no longer be read because the site\'s security keys (wp-config.php salts) changed. Type it again.', 'optikit' ),
				'general'       => __( 'Payment settings', 'optikit' ),
				'testWho'       => __( 'Gateways in test mode are shown to', 'optikit' ),
				'testAdmins'    => __( 'Administrators and shop managers only (recommended)', 'optikit' ),
				'testEveryone'  => __( 'Everyone (customers can pay into the test system; no real money is received)', 'optikit' ),
				'testHelp'      => __( 'Test mode lets you try a gateway on the live site. By default only you and your shop managers see a gateway while it is in test mode.', 'optikit' ),
				'retention'     => __( 'Erase payer details of payment form payments after (years)', 'optikit' ),
				'retentionHelp' => __( 'Name, mobile, e-mail and description are erased; amount, date, status and bank reference are kept as accounting records. Iranian law keeps commercial books at least ten years from the end of each year, hence the default of 11. 0 keeps the details.', 'optikit' ),
				/* translators: %s: cipher name, e.g. libsodium. */
				'encrypted'     => __( 'Passwords and merchant codes are stored encrypted (%s), with a key derived from the security keys in wp-config.php.', 'optikit' ),
				/* translators: %s: cipher name, e.g. libsodium. */
				'encryptedOwn'  => __( 'Passwords and merchant codes are stored encrypted (%s), with the key OPTIKIT_SECRETS_KEY from wp-config.php.', 'optikit' ),
				'notEncrypted'  => __( 'This server has neither sodium nor OpenSSL: passwords and merchant codes are stored as typed. Consider setting them as constants in wp-config.php.', 'optikit' ),
				'constantsHelp' => __( 'Any gateway field can also be set in wp-config.php, e.g. define( \'OPTIKIT_GATEWAY_MELLAT_PASSWORD\', \'…\' ); such fields are shown locked here and are never stored in the database.', 'optikit' ),
			),
		);
	}

	/**
	 * Transactions tab (first page).
	 *
	 * @return array<string, mixed>
	 */
	public function transactions(): array {
		$rest     = new Rest( $this->payments );
		$gateways = array();
		foreach ( $this->payments->gateways() as $id => $gateway ) {
			$gateways[] = array(
				'id'    => $id,
				'label' => $gateway->label(),
			);
		}
		$sources = array();
		foreach ( $this->payments->consumers() as $id => $consumer ) {
			$sources[] = array(
				'id'    => $id,
				'label' => isset( $consumer['label'] ) ? (string) $consumer['label'] : $id,
			);
			if ( isset( $consumer['sources'] ) && is_callable( $consumer['sources'] ) ) {
				try {
					$refs = (array) call_user_func( $consumer['sources'] );
				} catch ( \Throwable $error ) {
					$refs = array();
				}
				foreach ( $refs as $ref => $label ) {
					$sources[] = array(
						'id'    => $id . ':' . $ref,
						'label' => '— ' . (string) $label,
					);
				}
			}
		}
		return array(
			'list'     => $rest->transactions( array(), 1, 20 ),
			'perPage'  => 20,
			'gateways' => $gateways,
			'sources'  => $sources,
			'statuses' => array(
				array(
					'id'    => Payment::PAID,
					'label' => __( 'Paid', 'optikit' ),
				),
				array(
					'id'    => Payment::REDIRECTED,
					'label' => __( 'Waiting for payment', 'optikit' ),
				),
				array(
					'id'    => Payment::VERIFYING,
					'label' => __( 'Verifying', 'optikit' ),
				),
				array(
					'id'    => Payment::FAILED,
					'label' => __( 'Failed', 'optikit' ),
				),
				array(
					'id'    => Payment::CANCELLED,
					'label' => __( 'Cancelled', 'optikit' ),
				),
				array(
					'id'    => Payment::PENDING,
					'label' => __( 'Not started', 'optikit' ),
				),
			),
			'i18n'     => array(
				'all'       => __( 'All', 'optikit' ),
				'status'    => __( 'Status', 'optikit' ),
				'gateway'   => __( 'Gateway', 'optikit' ),
				'source'    => __( 'Source', 'optikit' ),
				'payer'     => __( 'Details', 'optikit' ),
				'search'    => __( 'Order, reference or payment ID', 'optikit' ),
				'filter'    => __( 'Filter', 'optikit' ),
				'id'        => __( 'ID', 'optikit' ),
				'date'      => __( 'Date', 'optikit' ),
				'for'       => __( 'For', 'optikit' ),
				'amount'    => __( 'Amount (rials)', 'optikit' ),
				'reference' => __( 'Reference', 'optikit' ),
				'details'   => __( 'Details', 'optikit' ),
				'hide'      => __( 'Hide', 'optikit' ),
				'empty'     => __( 'No payments yet.', 'optikit' ),
				'previous'  => __( 'Previous', 'optikit' ),
				'next'      => __( 'Next', 'optikit' ),
				/* translators: 1: page number, 2: number of pages, 3: number of payments. */
				'pageOf'    => __( 'Page %1$s of %2$s (%3$s payments)', 'optikit' ),
				'card'      => __( 'Card', 'optikit' ),
				'error'     => __( 'Error code', 'optikit' ),
				'authority' => __( 'Gateway token', 'optikit' ),
				'log'       => __( 'Log', 'optikit' ),
				'check'     => __( 'Check again with the gateway', 'optikit' ),
				'checking'  => __( 'Checking…', 'optikit' ),
				'openOrder' => __( 'Open', 'optikit' ),
				'test'      => __( 'Test', 'optikit' ),
				'testHelp'  => __( 'Made in the gateway\'s test mode: no real money was received.', 'optikit' ),
			),
		);
	}
}
