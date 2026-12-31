<?php
/**
 * WooCommerce as the first consumer of the payment layer (ADR-0041).
 *
 * @package Optikit
 */

namespace Optikit\Payments\WooCommerce;

use Optikit\Payments\Gateway_Settings;
use Optikit\Payments\Payment;
use Optikit\Payments\Payments;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers each enabled gateway as a WooCommerce payment method (classic
 * and block checkout) and turns payment results into order changes. Orders
 * are touched only through the CRUD API (HPOS-safe, ADR-0036).
 */
final class Integration {

	const CONSUMER     = 'woocommerce';
	const META_PAYMENT = '_optikit_payment_id';

	/**
	 * Payment layer.
	 *
	 * @var Payments
	 */
	private $payments;

	/**
	 * Creates the integration.
	 *
	 * @param Payments $payments Payment layer.
	 */
	public function __construct( Payments $payments ) {
		$this->payments = $payments;
	}

	/**
	 * Method id of a gateway in WooCommerce.
	 *
	 * @param string $gateway Gateway id.
	 * @return string
	 */
	public static function method_id( string $gateway ): string {
		return 'optikit_' . $gateway;
	}

	/**
	 * Registers WooCommerce as a consumer of the payment layer. Runs whenever
	 * the Feature is enabled (boot_always, ADR-0052), so an order paid while
	 * the store currency changed is still updated.
	 *
	 * @return void
	 */
	public function register_consumer(): void {
		$this->payments->register_consumer(
			self::CONSUMER,
			array(
				'label'      => __( 'WooCommerce order', 'optikit' ),
				'return_url' => array( $this, 'return_url' ),
				'on_paid'    => array( $this, 'on_paid' ),
				'on_failed'  => array( $this, 'on_failed' ),
				'edit_url'   => array( $this, 'edit_url' ),
			)
		);
	}

	/**
	 * Adds the payment methods and notices (only where the Feature is available).
	 *
	 * @return void
	 */
	public function register(): void {
		add_filter( 'woocommerce_payment_gateways', array( $this, 'add_methods' ) );
		add_action( 'woocommerce_blocks_payment_method_type_registration', array( $this, 'add_block_methods' ) );
		add_action( 'before_woocommerce_pay', array( $this, 'print_notice' ) );
		add_action( 'woocommerce_before_checkout_form', array( $this, 'print_notice' ), 5 );
	}

	/**
	 * Filter `woocommerce_payment_gateways`.
	 *
	 * @param mixed $methods Methods (class names or objects).
	 * @return mixed
	 */
	public function add_methods( $methods ) {
		if ( ! is_array( $methods ) ) {
			return $methods;
		}
		foreach ( $this->payments->enabled_gateways() as $gateway ) {
			$methods[] = new WC_Gateway( $gateway, $this->payments );
		}
		return $methods;
	}

	/**
	 * Action `woocommerce_blocks_payment_method_type_registration`.
	 *
	 * @param mixed $registry Payment method registry of the blocks.
	 * @return void
	 */
	public function add_block_methods( $registry ): void {
		if ( ! is_object( $registry ) || ! method_exists( $registry, 'register' ) ) {
			return;
		}
		foreach ( $this->payments->enabled_gateways() as $gateway ) {
			$settings = Gateway_Settings::get( $gateway );
			$payments = $this->payments;
			$visible  = static function () use ( $payments, $gateway ): bool {
				return $payments->offered( $gateway );
			};
			$registry->register( new Blocks_Method( self::method_id( $gateway->id() ), '' !== $settings['title'] ? (string) $settings['title'] : $gateway->label(), (string) $settings['description'], $visible ) );
		}
	}

	/**
	 * The order of a payment.
	 *
	 * @param Payment $payment Payment.
	 * @return \WC_Order|null
	 */
	private static function order( Payment $payment ): ?\WC_Order {
		$order = wc_get_order( (int) $payment->consumer_ref() );
		return $order instanceof \WC_Order ? $order : null;
	}

	/**
	 * Consumer: the payment is verified.
	 *
	 * @param Payment $payment Payment.
	 * @return void
	 */
	public function on_paid( Payment $payment ): void {
		$order = self::order( $payment );
		if ( null === $order ) {
			return;
		}
		$label = $this->label( $payment );
		/* translators: 1: payment method, 2: amount in rials, 3: bank reference, 4: masked card, 5: OptiKit payment id. */
		$note = sprintf( __( '%1$s: payment of %2$s rials verified. Reference: %3$s. Card: %4$s. (OptiKit payment #%5$d)', 'optikit' ), $label, number_format_i18n( $payment->amount() ), $payment->reference(), '' !== $payment->card_mask() ? $payment->card_mask() : '-', $payment->id() );
		if ( $payment->is_test() ) {
			// Test mode (H2, ADR-0052): never a paid order; the owner sees why on the order.
			$order->update_status( 'on-hold', $note . ' ' . __( 'TEST MODE: this payment was made on the gateway\'s test system and no money was received. Do not ship this order.', 'optikit' ) );
			return;
		}
		if ( $order->is_paid() ) {
			// A second attempt that was also paid: the money must go back to the customer by hand.
			$order->add_order_note( $note . ' ' . __( 'The order was already paid: refund this payment to the customer.', 'optikit' ) );
			return;
		}
		$expected = Payments::to_rials( $order->get_total( 'edit' ), $order->get_currency() );
		if ( $expected !== $payment->amount() ) {
			$order->update_status( 'on-hold', $note . ' ' . __( 'The amount does not match the order total: check the order before shipping.', 'optikit' ) );
			return;
		}
		$order->add_order_note( $note );
		$order->payment_complete( $payment->reference() );
	}

	/**
	 * Consumer: the payment failed or was cancelled.
	 *
	 * @param Payment $payment Payment.
	 * @return void
	 */
	public function on_failed( Payment $payment ): void {
		$order = self::order( $payment );
		if ( null === $order || $order->is_paid() ) {
			return;
		}
		$label = $this->label( $payment );
		if ( Payment::CANCELLED === $payment->status() ) {
			/* translators: 1: payment method, 2: OptiKit payment id. */
			$order->add_order_note( sprintf( __( '%1$s: the customer cancelled the payment (OptiKit payment #%2$d).', 'optikit' ), $label, $payment->id() ) );
			return;
		}
		/* translators: 1: payment method, 2: error code, 3: OptiKit payment id. */
		$order->update_status( 'failed', sprintf( __( '%1$s: payment not verified (code %2$s, OptiKit payment #%3$d).', 'optikit' ), $label, $payment->error_code(), $payment->id() ) );
	}

	/**
	 * Consumer: where the customer goes after the gateway.
	 *
	 * @param Payment $payment Payment.
	 * @param string  $outcome paid, failed, cancelled or pending.
	 * @return string
	 */
	public function return_url( Payment $payment, string $outcome ): string {
		$order = self::order( $payment );
		if ( null === $order ) {
			return wc_get_page_permalink( 'shop' );
		}
		if ( 'paid' === $outcome || 'pending' === $outcome || $order->is_paid() ) {
			return $order->get_checkout_order_received_url();
		}
		return add_query_arg( 'optikit_payment', 'cancelled' === $outcome ? 'cancelled' : 'failed', $order->get_checkout_payment_url() );
	}

	/**
	 * Consumer: admin link to the order.
	 *
	 * @param Payment $payment Payment.
	 * @return string
	 */
	public function edit_url( Payment $payment ): string {
		$order = self::order( $payment );
		return null === $order ? '' : $order->get_edit_order_url();
	}

	/**
	 * Gateway name of a payment.
	 *
	 * @param Payment $payment Payment.
	 * @return string
	 */
	private function label( Payment $payment ): string {
		$gateway = $this->payments->gateway( $payment->gateway() );
		return null === $gateway ? $payment->gateway() : $gateway->label();
	}

	/**
	 * Order-pay / checkout page after a failed or cancelled payment: a fixed
	 * message (nothing from the URL is printed).
	 *
	 * @return void
	 */
	public function print_notice(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only choice between two fixed messages.
		$state = isset( $_GET['optikit_payment'] ) ? sanitize_key( wp_unslash( $_GET['optikit_payment'] ) ) : '';
		if ( 'cancelled' === $state ) {
			wc_print_notice( __( 'The payment was cancelled. You can try again or choose another payment method.', 'optikit' ), 'notice' );
		} elseif ( 'failed' === $state ) {
			wc_print_notice( __( 'The payment was not completed. If money was taken from your account, the bank returns it automatically. You can try again.', 'optikit' ), 'error' );
		}
	}
}
