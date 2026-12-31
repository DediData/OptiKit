<?php
/**
 * One OptiKit payment gateway as a WooCommerce payment method (ADR-0041).
 *
 * Loaded only from WooCommerce hooks, so WC_Payment_Gateway exists.
 *
 * @package Optikit
 */

namespace Optikit\Payments\WooCommerce;

use Optikit\Core\Feature_Registry;
use Optikit\Payments\Gateway;
use Optikit\Payments\Gateway_Settings;
use Optikit\Payments\Payments;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings live on OptiKit → Payment Gateways (not in WooCommerce's
 * settings), so the method has no form fields of its own.
 */
final class WC_Gateway extends \WC_Payment_Gateway {

	/**
	 * Driver.
	 *
	 * @var Gateway
	 */
	private $driver;

	/**
	 * Payment layer.
	 *
	 * @var Payments
	 */
	private $payments;

	/**
	 * Creates the method.
	 *
	 * @param Gateway  $driver   Driver.
	 * @param Payments $payments Payment layer.
	 */
	public function __construct( Gateway $driver, Payments $payments ) {
		$this->driver             = $driver;
		$this->payments           = $payments;
		$this->id                 = Integration::method_id( $driver->id() );
		$this->method_title       = $driver->label();
		$this->method_description = __( 'Settings of this payment method are on OptiKit → Payment Gateways.', 'optikit' );
		$this->has_fields         = false;
		$this->supports           = array( 'products' );
		$settings                 = Gateway_Settings::get( $driver );
		$this->title              = '' !== $settings['title'] ? (string) $settings['title'] : $driver->label();
		$this->description        = (string) $settings['description'];
		$this->enabled            = 'yes';
		$this->form_fields        = array();
	}

	/**
	 * Available only for orders priced in a currency the gateways understand,
	 * and, while the gateway is in test mode, only to the visitors allowed to
	 * test it (ADR-0054).
	 *
	 * @return bool
	 */
	public function is_available() {
		return isset( Payments::CURRENCIES[ strtoupper( get_woocommerce_currency() ) ] ) && $this->payments->offered( $this->driver ) && parent::is_available();
	}

	/**
	 * WooCommerce settings screen of the method: a link to OptiKit.
	 *
	 * @return void
	 */
	public function admin_options() {
		printf(
			'<h2>%1$s</h2><p>%2$s <a href="%3$s">%4$s</a></p>',
			esc_html( $this->method_title ),
			esc_html__( 'Settings of this payment method are on OptiKit → Payment Gateways.', 'optikit' ),
			esc_url( Feature_Registry::screen_url( 'payments', 'gateways' ) . '#optikit-gateway-' . $this->driver->id() ),
			esc_html__( 'Open settings', 'optikit' )
		);
	}

	/**
	 * Starts the payment and sends the customer to the gateway.
	 *
	 * @param int $order_id Order id.
	 * @return array<string, string>
	 */
	public function process_payment( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order instanceof \WC_Order ) {
			wc_add_notice( __( 'The order could not be found.', 'optikit' ), 'error' );
			return array( 'result' => 'failure' );
		}
		$result = $this->payments->create(
			array(
				'gateway'      => $this->driver->id(),
				'consumer'     => Integration::CONSUMER,
				'consumer_ref' => (string) $order->get_id(),
				'amount'       => $order->get_total( 'edit' ),
				'currency'     => $order->get_currency(),
				/* translators: %s: order number. */
				'description'  => sprintf( __( 'Order #%s', 'optikit' ), $order->get_order_number() ),
				'mobile'       => $order->get_billing_phone(),
				'email'        => $order->get_billing_email(),
			)
		);
		if ( is_wp_error( $result ) ) {
			$data = $result->get_error_data();
			$code = is_array( $data ) && isset( $data['code'] ) ? (string) $data['code'] : $result->get_error_code();
			/* translators: 1: payment method, 2: error code. */
			$order->add_order_note( sprintf( __( '%1$s: the payment could not be started (code %2$s).', 'optikit' ), $this->driver->label(), $code ) );
			wc_add_notice( $result->get_error_message(), 'error' );
			return array( 'result' => 'failure' );
		}
		$order->update_meta_data( Integration::META_PAYMENT, (string) $result['payment']->id() );
		/* translators: 1: payment method, 2: OptiKit payment id. */
		$order->add_order_note( sprintf( __( 'Customer sent to %1$s (OptiKit payment #%2$d).', 'optikit' ), $this->driver->label(), $result['payment']->id() ) );
		$order->save();
		return array(
			'result'   => 'success',
			'redirect' => $result['redirect'],
		);
	}
}
